/*
 * Runs in <head>, before the page paints: marks <html> with "js" so CSS can hide
 * the static monster until the sand version has formed (see .js .monster-stage in app.css).
 */
document.documentElement.classList.add('js');
