
/* =========================================
   ROOM DETAIL GALLERY - NTTH HOTEL
========================================= */

document.addEventListener("DOMContentLoaded", function () {

    const galleryButtons = document.querySelectorAll(
        ".gallery-image-button"
    );

    const extraImages = document.querySelectorAll(
        "#galleryExtraImages [data-image-url]"
    );

    const lightbox = document.getElementById(
        "roomGalleryLightbox"
    );

    const lightboxImage = document.getElementById(
        "galleryLightboxImage"
    );

    const lightboxCounter = document.getElementById(
        "galleryLightboxCounter"
    );

    const closeButton = document.getElementById(
        "galleryLightboxClose"
    );

    const prevButton = document.getElementById(
        "galleryLightboxPrev"
    );

    const nextButton = document.getElementById(
        "galleryLightboxNext"
    );

    if (!lightbox || !galleryButtons.length) {
        return;
    }

    /* =========================
       TẬP HỢP TẤT CẢ ẢNH
    ========================= */

    const imageElements = [
        ...galleryButtons,
        ...extraImages
    ];

    const images = imageElements
        .map(element => ({
            index: Number(element.dataset.galleryIndex),
            url: element.dataset.imageUrl
        }))
        .filter(image => image.url)
        .sort((a, b) => a.index - b.index);

    let currentIndex = 0;
    let previousFocus = null;

    /* =========================
       HIỂN THỊ ẢNH HIỆN TẠI
    ========================= */

    function showImage(index) {

        if (!images.length) {
            return;
        }

        currentIndex = (
            index + images.length
        ) % images.length;

        lightboxImage.src =
            images[currentIndex].url;

        lightboxImage.alt =
            `Ảnh phòng ${currentIndex + 1}`;

        lightboxCounter.textContent =
            `${currentIndex + 1} / ${images.length}`;
    }

    /* =========================
       MỞ LIGHTBOX
    ========================= */

    function openLightbox(index) {

        previousFocus = document.activeElement;

        showImage(index);

        lightbox.hidden = false;

        document.body.style.overflow = "hidden";

        closeButton.focus();
    }

    /* =========================
       ĐÓNG LIGHTBOX
    ========================= */

    function closeLightbox() {

        lightbox.hidden = true;

        lightboxImage.removeAttribute("src");

        document.body.style.overflow = "";

        if (previousFocus) {
            previousFocus.focus();
        }
    }

    /* =========================
       SỰ KIỆN CLICK ẢNH
    ========================= */

    galleryButtons.forEach(button => {

        button.addEventListener("click", function () {

            const index = Number(
                button.dataset.galleryIndex
            );

            openLightbox(index);
        });
    });

    /* =========================
       NÚT CHUYỂN ẢNH
    ========================= */

    prevButton.addEventListener("click", function () {
        showImage(currentIndex - 1);
    });

    nextButton.addEventListener("click", function () {
        showImage(currentIndex + 1);
    });

    /* =========================
       NÚT ĐÓNG
    ========================= */

    closeButton.addEventListener(
        "click",
        closeLightbox
    );

    /* =========================
       NHẤN RA NGOÀI ẢNH
    ========================= */

    lightbox.addEventListener("click", function (event) {

        if (event.target === lightbox) {
            closeLightbox();
        }
    });

    /* =========================
       ĐIỀU KHIỂN BẰNG BÀN PHÍM
    ========================= */

    document.addEventListener("keydown", function (event) {

        if (lightbox.hidden) {
            return;
        }

        if (event.key === "Escape") {

            closeLightbox();

        } else if (event.key === "ArrowLeft") {

            showImage(currentIndex - 1);

        } else if (event.key === "ArrowRight") {

            showImage(currentIndex + 1);

        } else if (event.key === "Tab") {

            const buttons = [
                closeButton,
                prevButton,
                nextButton
            ];

            const focusedIndex = buttons.indexOf(
                document.activeElement
            );

            if (event.shiftKey) {

                if (focusedIndex <= 0) {
                    event.preventDefault();
                    nextButton.focus();
                }

            } else if (focusedIndex === buttons.length - 1) {

                event.preventDefault();
                closeButton.focus();

            }
        }
    });

});
