# AiBotDetector und UA-Standardliste

**Status:** geschlossen

## Ziel
UA-Matching mit Wortgrenzen, Standardliste (Matomo-Chatbots), zusätzliche und ignorierte UAs (Vorlage: Referenzbundle).

## Akzeptanzkriterien
- [x] ChatGPT-User, Claude-User, Perplexity-User etc. werden erkannt
- [x] Googlebot, GPTBot, ClaudeBot, Browser-UAs nicht
- [x] Wortgrenzen: "code" trifft nicht "VSCode"; ignorierte UAs gewinnen
- [x] Unit-Tests grün
