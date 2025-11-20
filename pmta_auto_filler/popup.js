document.getElementById("launchBtn").addEventListener("click", () => {
  const ip = document.getElementById("ipInput").value.trim();
  if (!ip) return alert("⚠️ IP vide !");
  chrome.runtime.sendMessage({ action: "set_ip", ip: ip });
});
