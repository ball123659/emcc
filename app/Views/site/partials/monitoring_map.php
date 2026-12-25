<section class="map-section" id="map" aria-label="<?= esc(t('แผนที่จุดตรวจวัด', 'Monitoring map'), 'attr') ?>">
    <iframe class="map-frame" src="<?= esc(parse_url(site_url('map'), PHP_URL_PATH), 'attr') ?>" title="<?= esc(t('แผนที่สถานีตรวจวัด', 'Monitoring station map'), 'attr') ?>" allowfullscreen></iframe>
</section>
