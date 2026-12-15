<div class="search-field province-search-field">
    <label for="provinceSearch">Địa điểm</label>
    <input
        type="text"
        id="provinceSearch"
        name="province"
        placeholder="Tìm kiếm địa điểm"
        value="<?= htmlspecialchars($selectedProvince, ENT_QUOTES, 'UTF-8') ?>"
        autocomplete="off"
        role="combobox"
        aria-autocomplete="list"
        aria-expanded="false"
        aria-controls="provinceSuggestions"
        aria-describedby="provinceSearchStatus"
        required
    >
    <div class="province-suggestions" id="provinceSuggestions" role="listbox" aria-label="Gợi ý tỉnh" hidden></div>
    <span id="provinceSearchStatus" class="province-search-status" role="status"><?= $provinceLoadError ? 'Không thể tải danh sách tỉnh.' : '' ?></span>
    <script type="application/json" id="provinceSearchData"><?= json_encode(
        $provinceOptions,
        JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE
    ) ?></script>
</div>
