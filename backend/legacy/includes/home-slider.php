<?php

require_once dirname(__DIR__, 2) . '/legacy/legacy-database.php';
require_once dirname(__DIR__, 2) . '/app/Legacy/Models/Banner.php';


$bannerModel =
    new Banner($pdo);


$banners =
    $bannerModel->getActiveBanners();

?>


<section class="hero-slider">

    <?php if (count($banners) > 0): ?>


        <div class="slides">

            <?php foreach ($banners as $index => $banner): ?>

                <div
                    class="hero-slide
                    <?= $index === 0 ? 'active' : '' ?>"
                >


                    <?php if (!empty($banner['link'])): ?>

                        <a
                            href="<?= htmlspecialchars(
                                $banner['link']
                            ) ?>"
                            class="banner-link"
                        >

                            <img
                                src="<?= htmlspecialchars(
                                    $banner['image']
                                ) ?>"
                                alt="Banner"
                            >

                        </a>


                    <?php else: ?>


                        <img
                            src="<?= htmlspecialchars(
                                $banner['image']
                            ) ?>"
                            alt="Banner"
                        >


                    <?php endif; ?>


                </div>

            <?php endforeach; ?>

        </div>



        <!-- =========================
             NÚT TRÁI / PHẢI
        ========================= -->

        <?php if (count($banners) > 1): ?>


            <button
                type="button"
                class="slider-arrow slider-prev"
                id="sliderPrev"
                aria-label="Banner trước"
            >
                &#10094;
            </button>


            <button
                type="button"
                class="slider-arrow slider-next"
                id="sliderNext"
                aria-label="Banner tiếp theo"
            >
                &#10095;
            </button>



            <!-- =========================
                 DOTS
            ========================= -->

            <div class="slider-dots">

                <?php foreach ($banners as $index => $banner): ?>

                    <button
                        type="button"
                        class="slider-dot
                        <?= $index === 0 ? 'active' : '' ?>"
                        data-slide="<?= $index ?>"
                        aria-label="Banner <?= $index + 1 ?>"
                    >
                    </button>

                <?php endforeach; ?>

            </div>


        <?php endif; ?>


    <?php else: ?>


        <div class="no-banner">

            Chưa có banner nào.

        </div>


    <?php endif; ?>

</section>
