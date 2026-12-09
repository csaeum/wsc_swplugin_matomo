# Varnish und andere Reverse Proxys

**Was gilt:** Bei `shopware.http_cache.reverse_proxy.enabled: true` liefert der Proxy Treffer aus, ohne dass
PHP läuft. Kein Plugin-Code kann diese Abrufe sehen. Das Plugin trackt nur Requests, die PHP erreichen
(Cache-Fehlschläge und Requests, die der Proxy durchreicht).

**Lösung:** KI-Chatbot-Abrufe am Cache vorbeileiten. Sie sind nutzergetriggert und selten, der Mehraufwand
ist gering. Im Shopware-Standard-VCL in `vcl_recv` ergänzen:

```vcl
sub vcl_recv {
    # AI chatbot fetches must reach PHP so that the WSC Matomo plugin can report them
    if (req.http.User-Agent ~ "(?i)(chatgpt-user|claude-user|perplexity-user|mistralai-user|gemini-deep-research|google-notebooklm|google-gemininotebook)") {
        return (pass);
    }
    # ... existing rules
}
```

Die Liste muss zu den User-Agents im Plugin passen (Standardliste plus eigene Ergänzungen).

**Status: ungetestet.** Der Pfad "PHP wird erreicht, Plugin trackt" ist durch den Test ohne Cache abgedeckt;
das VCL-Snippet selbst wurde noch nicht gegen einen echten Varnish geprüft. Dasselbe Prinzip gilt für
Fastly, Cloudflare und andere Proxys (Bypass für diese User-Agents), ebenfalls ungetestet.

**Alternative ohne Plugin:** Matomo bietet fertige Integrationen für Cloudflare und CloudFront sowie das
Auswerten von Proxy-Logs per HTTP Tracking API. Das ist nicht Teil dieses Plugins.
