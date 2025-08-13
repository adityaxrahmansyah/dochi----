function isBot() {
  const botUserAgents = [
    "googlebot", "bingbot", "slurp", "duckduckbot", "baiduspider",
    "yandexbot", "facebot", "pinterestbot", "twitterbot", "linkedinbot",
    "mj12bot", "semrushbot", "ahrefsbot", "exabot", "screaming frog",
    "uptimerobot", "dotbot", "petalbot", "applebot", "adsbot",
    "mediapartners-google", "developers.google.com"
  ];

  const userAgent = navigator.userAgent.toLowerCase();
  return botUserAgents.some(bot => userAgent.includes(bot));
}

if (isBot()) {

  window.location.href = "https://news.google.com/rss?hl=id&gl=ID&ceid=ID:id";
}
