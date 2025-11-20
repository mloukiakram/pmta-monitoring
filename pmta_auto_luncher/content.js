chrome.storage.local.get("auto_ip", (data) => {
  const ip = data.auto_ip;

  if (!ip) {
    console.warn("❌ Aucun IP trouvé dans chrome.storage.local");
    return;
  }

  const textarea = document.querySelector("textarea");
  if (textarea) {
    textarea.value = ip;
    console.log("✅ IP injectée :", ip);
  } else {
    console.warn("❌ Champ de texte non trouvé");
  }
});
