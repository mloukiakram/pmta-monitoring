document.getElementById("injectBtn").addEventListener("click", () => {
  const ip = document.getElementById("ipInput").value.trim();
  if (!ip) return alert("❌ IP vide !");
  openLauncher(ip);
});

document.getElementById("defaultBtn").addEventListener("click", () => {
  openLauncher("192.168.1.100");
});

function openLauncher(ip) {
  chrome.tabs.create({
    url: `launcher.html?ip=${encodeURIComponent(ip)}`
  });
}
