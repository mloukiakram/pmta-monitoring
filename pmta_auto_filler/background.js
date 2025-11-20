let currentIP = "";

chrome.runtime.onMessage.addListener((msg, sender, sendResponse) => {
    if (msg.action === "set_ip") {
        currentIP = msg.ip;
        chrome.storage.local.set({ auto_ip: currentIP }, () => {
            chrome.tabs.create({ url: "http://lightisgreen.gm2solution.net/pmtas.php" });
        });
    }

    if (msg.action === "get_ip") {
        chrome.storage.local.get("auto_ip", (data) => {
            sendResponse(data.auto_ip || "");
        });
        return true; // for async response
    }
});
