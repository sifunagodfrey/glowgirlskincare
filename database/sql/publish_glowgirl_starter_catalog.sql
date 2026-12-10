-- Optional: run after installing the storefront files and the pass 2 seed.
-- Publishes only the 12 starter rows. Prices and stock stay as entered.
-- Unpriced products show Price coming soon and cannot be added to the web cart.
USE glowgirlskincare;

UPDATE su_products
SET is_active = 1
WHERE is_active = 0
  AND slug IN (
      'collagen-night-wrapping-mask',
      'soothing-oat-sheet-mask',
      'gentle-pha-exfoliating-toner',
      'gentle-low-ph-gel-cleanser',
      'centella-cleansing-oil',
      'niacinamide-zinc-serum',
      'vitamin-c-glow-serum',
      'hyaluronic-acid-panthenol-serum',
      'ceramide-barrier-cream',
      'lightweight-cica-gel-cream',
      'invisible-daily-sunscreen-spf-50',
      'tinted-mineral-sunscreen-spf-50'
  );

SELECT ROW_COUNT() AS starters_published;
