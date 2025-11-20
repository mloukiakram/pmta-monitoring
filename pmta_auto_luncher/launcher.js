// Récupère l'IP depuis l'URL : ?ip=192.168.1.100
const params = new URLSearchParams(window.location.search);
const ip = params.get("ip");

if (ip) {
  chrome.storage.local.set({ auto_ip: ip }, () => {
    window.location.href = "http://lightisgreen.gm2solution.net/pmtas.php";
  });
} else {
  document.body.innerHTML = "<p style='color:red;'>❌ IP manquante dans l’URL</p>";
}
