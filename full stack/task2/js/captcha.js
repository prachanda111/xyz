// "New code" button: loads a fresh CAPTCHA image (the ?r= number stops the browser using a cached one)
document.getElementById("captcha-refresh").addEventListener("click", function () {
    document.getElementById("captcha-img").src = "captcha.php?r=" + Date.now();
    document.getElementById("captcha").value = "";
});
