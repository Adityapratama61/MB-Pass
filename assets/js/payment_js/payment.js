const paymentType = document.getElementById("paymentType");
const paymentResult = document.getElementById("paymentResult");

paymentType.addEventListener("change", function () {
    paymentResult.innerHTML = "";

    if (this.value === "bank") {
        const va = generateVA();
        paymentResult.innerHTML = `
            <div class="bank active">
                <div class="bank-header">
                    <b>Virtual Account (Simulasi)</b>
                    <span>Dicek Otomatis</span>
                </div>
                <div class="rekening">
                    <span>Nomor VA</span>
                    <div class="va">
                        <b>${va}</b>
                        <button onclick="copyText('${va}')">Salin</button>
                    </div>
                    <small>a.n PT Salak Adventure Indonesia</small>
                </div>
                <div class="note">
                    * Ini adalah Virtual Account palsu untuk keperluan simulasi.
                </div>
            </div>
        `;
    }

    if (this.value === "qr") {
        const qrText = "SIMULATED_PAYMENT_" + Date.now();
        paymentResult.innerHTML = `
            <div class="bank active">
                <div class="bank-header">
                    <b>QR Code Pembayaran</b>
                    <span>Scan QR</span>
                </div>
                <div style="text-align:center; margin-top:15px;">
                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=${qrText}" alt="QR Code">
                    <p style="font-size:12px; margin-top:10px;">
                        * QR ini bersifat simulasi, tidak dapat digunakan untuk pembayaran nyata.
                    </p>
                </div>
            </div>
        `;
    }

    if (this.value === "wallet") {
        const walletNumber = generateWallet();
        paymentResult.innerHTML = `
            <div class="bank active">
                <div class="bank-header">
                    <b>Dompet Digital</b>
                    <span>Transfer Manual</span>
                </div>
                <div class="rekening">
                    <span>Nomor Dompet</span>
                    <div class="va">
                        <b>${walletNumber}</b>
                        <button onclick="copyText('${walletNumber}')">Salin</button>
                    </div>
                    <small>a.n Salak Adventure</small>
                </div>
                <div class="note">
                    * Nomor dompet digital ini hanya untuk simulasi pembayaran.
                </div>
            </div>
        `;
    }
});

function generateVA() {
    return "88" + Math.floor(1000000000 + Math.random() * 9000000000);
}

function generateWallet() {
    return "08" + Math.floor(100000000 + Math.random() * 900000000);
}

function copyText(text) {
    navigator.clipboard.writeText(text);
    alert("Berhasil disalin: " + text);
}