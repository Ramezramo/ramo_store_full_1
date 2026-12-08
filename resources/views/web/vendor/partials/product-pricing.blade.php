<script>
function vendorEffectivePrice(regular, sale, discount, groupSale = 0) {
  const raw = discount > 0 ? regular * (1 - discount / 100)
    : sale > 0 && sale < regular ? sale
    : groupSale > 0 && groupSale < regular ? groupSale : regular;
  return Math.round((raw + Number.EPSILON) * 100) / 100;
}
function vendorPriceError(regular, sale, discount, groupSale = 0) {
  if (!Number.isFinite(regular) || regular <= 0) return 'Enter a regular price greater than zero.';
  if (sale > regular || groupSale > regular) return 'The sale price cannot exceed the regular price.';
  if (vendorEffectivePrice(regular, sale, discount, groupSale) < 0.01)
    return 'The final price must be at least 0.01 EGP. Increase the price or reduce the discount.';
  return '';
}
function vendorSimplePriceIssues(form, discount) {
  const regular = Number(form.elements.namedItem('regular_price').value);
  const sale = Number(form.elements.namedItem('sale_price').value || 0);
  const error = vendorPriceError(regular, sale, discount);
  return error ? [error] : [];
}
</script>
