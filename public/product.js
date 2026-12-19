document.addEventListener('DOMContentLoaded', function() {
    const mainPhoto = document.getElementById('main-photo');
    const thumbs = document.querySelectorAll('.product__thumb');

    if (!mainPhoto || thumbs.length === 0) {
        return;
    }

    thumbs.forEach(function(btn) {
        btn.addEventListener('click', function() {
            const newSrc = this.getAttribute('data-src');
            
            // 1. Меняем большую картинку
            if (newSrc) {
                mainPhoto.src = newSrc;
            }

            // 2. Убираем класс активности у ВСЕХ миниатюр
            thumbs.forEach(function(b) {
                b.classList.remove('product__thumb--active');
            });

            // 3. Делаем активной ту, на которую кликнули
            this.classList.add('product__thumb--active');
        });
    });
});