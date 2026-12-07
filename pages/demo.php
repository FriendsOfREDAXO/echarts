<?php

/**
 * Alte Demo-Seite: Inhalt steht seit der Zusammenlegung unter „Beispiele“ (gallery) im Abschnitt „Für Entwickler“.
 * Seite bleibt (versteckt) erhalten, damit Lesezeichen weiter funktionieren.
 */
rex_response::sendRedirect(rex_url::backendPage('echarts/gallery', [], false) . '#echarts-developer');
