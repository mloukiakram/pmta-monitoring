chrome.runtime.sendMessage({ action: "get_ip" }, (ip) => {
    if (ip && typeof ip === "string") {
        const textarea = document.querySelector("textarea");
        if (textarea) {
            textarea.value = ip;
            console.log("✅ IP injectée :", ip);
        } else {
            console.warn("❌ Zone de saisie introuvable !");
        }
    } else {
        console.warn("❌ Aucun IP reçu !");
    }
});
