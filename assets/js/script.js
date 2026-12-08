// Fungsi JavaScript sekarang HANYA digunakan untuk preview foto sebelum dikirim ke PHP
function previewImage(event) {
    const reader = new FileReader();
    reader.onload = function(){
        const preview = document.getElementById('preview');
        preview.src = reader.result;
        preview.style.display = 'block';
        document.getElementById('uploadContent').style.display = 'none';
        
        // Aktifkan tombol submit form
        document.getElementById('analyzeBtn').disabled = false;
    }
    if(event.target.files[0]){
        reader.readAsDataURL(event.target.files[0]);
    }
}

