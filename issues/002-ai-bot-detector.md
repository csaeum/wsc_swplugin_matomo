# AiBotDetector und UA-Standardliste

**Status:** offen

## Ziel
UA-Matching mit Wortgrenzen, Standardliste (Matomo-Chatbots), zusätzliche und ignorierte UAs (Vorlage: Referenzbundle).

## Akzeptanzkriterien
- [ ] ChatGPT-User, Claude-User, Perplexity-User etc. werden erkannt
- [ ] Googlebot, GPTBot, ClaudeBot, Browser-UAs nicht
- [ ] Wortgrenzen: "code" trifft nicht "VSCode"; ignorierte UAs gewinnen
- [ ] Unit-Tests grün
