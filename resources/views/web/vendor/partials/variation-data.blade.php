@php
  // Build variation rows for edit mode. A row is explicitly either a real
  // color (with a hex code) or a generic attribute value such as "6 GB RAM".
  $editColorRows = [];
  if ($hasVariations && $dbVariations->count()) {
      foreach ($dbVariations as $dv) {
          $attrs = is_array($dv->attributes ?? null) ? $dv->attributes : [];
          $isColor = isset($attrs['Color']) && trim((string)$attrs['Color']) !== '';

          if ($isColor) {
              $rowType      = 'color';
              $attributeName = 'Color';
              $optionName   = (string)$attrs['Color'];
              $colorCode    = isset($attrs['_color_code']) ? (string)$attrs['_color_code'] : '';
          } else {
              $attributePairs = array_filter(
                  $attrs,
                  fn($key) => !in_array(strtolower((string)$key), ['size', '_color_code'], true),
                  ARRAY_FILTER_USE_KEY
              );
              $attributeName = $attributePairs ? (string)array_key_first($attributePairs) : 'Option';
              $optionName    = $attributePairs ? (string)reset($attributePairs) : 'Default';
              $rowType       = 'attribute';
              $colorCode     = '';
          }

          // Preserve legacy free-form attributes by displaying their remaining
          // values as the secondary option label when no explicit Size exists.
          if (isset($attrs['Size']) && trim((string)$attrs['Size']) !== '') {
              $size = (string)$attrs['Size'];
          } else {
              $remaining = array_filter(
                  $attrs,
                  fn($key) => strtolower((string)$key) !== 'color' && strtolower((string)$key) !== '_color_code' && strtolower((string)$key) !== strtolower($attributeName),
                  ARRAY_FILTER_USE_KEY
              );
              $size = $remaining ? implode(' / ', array_values($remaining)) : 'Default';
          }

          $rowKey = $rowType . '|' . $attributeName . '|' . $optionName;
          if (!isset($editColorRows[$rowKey])) {
              $editColorRows[$rowKey] = [
                  'type'             => $rowType,
                  'attribute_name'   => $attributeName,
                  'name'             => $optionName,
                  'color_code'       => $colorCode,
                  'sizes'            => [],
                  'price_map'        => [],
                  'sale_price_map'   => [],
                  'stock'            => [],
                  'stock_status_map' => [],
                  'status_map'       => [],
                  'sale_price'       => '',
                  'images'           => [],
                  'existing_variations' => [],
              ];
          }

          foreach ((array) ($dv->images ?? []) as $imagePath) {
              if ($imagePath && !in_array($imagePath, $editColorRows[$rowKey]['images'], true)) {
                  $editColorRows[$rowKey]['images'][] = $imagePath;
              }
          }

          $editColorRows[$rowKey]['sizes'][]                 = $size;
          $editColorRows[$rowKey]['existing_variations'][$size] = $dv->id;
          $editColorRows[$rowKey]['price_map'][$size]        = $dv->regular_price ?? 0;
          $editColorRows[$rowKey]['stock'][$size]             = $dv->stock_quantity ?? 0;
          $editColorRows[$rowKey]['stock_status_map'][$size]  = $dv->stock_status ?? 'instock';
          $editColorRows[$rowKey]['status_map'][$size]        = $dv->status ?? 'publish';
          $editColorRows[$rowKey]['model_number_map'][$size] = $dv->model_number ?? '';
          $dvSale = (float)($dv->sale_price ?? 0);
          $dvReg  = (float)($dv->regular_price ?? 0);
          // A calculated product discount is not a manual sale price.
          if ((float) ($product->discount_percentage ?? 0) === 0.0 && $dvSale > 0 && $dvReg > 0 && $dvSale < $dvReg) {
              $editColorRows[$rowKey]['sale_price_map'][$size] = $dvSale;
          }
      }
  }
  $editColorRows = array_values($editColorRows);
  if ((!$inline || old('_section') === 'variations') && is_array(old('colors'))) {
    $editColorRows = [];
    foreach (array_filter(old('colors'), 'is_array') as $index => $row) {
      $row['images'] = $row['existing_images'] ?? [];
      $row['image_urls'] = old('variation_image_urls')[$index] ?? '';
      $editColorRows[] = $row;
    }
  }
@endphp
<script type="application/json" id="variation-initial-data">@json($editColorRows)</script>
