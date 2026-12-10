{{-- Shared desktop filter-sidebar styling: used by products, categories and offers. --}}
<style>
@media (min-width: 768px) {
  aside.glowgirl-filter-sidebar {
    width: 248px !important; min-width: 248px; flex-shrink: 0;
    background: #fff; padding: 12px 16px 18px;
    border-right: 1px solid #e6e6e9;
    color: #101827; font-size: 13px;
  }
  .glowgirl-filter-sidebar .glowgirl-filter-header {margin-bottom:12px; border-bottom:1px solid #e1e1e4; padding-bottom:10px;}
  .glowgirl-filter-sidebar .glowgirl-filter-title {
    display:flex; align-items:center; gap:10px; margin: 0 0 9px;
    padding: 0; font-size: 21px; font-weight: 700; line-height: 1.3;
  }
  .glowgirl-filter-sidebar .glowgirl-filter-title i {font-size:20px;font-weight:400}
  .glowgirl-filter-sidebar .glowgirl-filter-reset {font-size:13px !important; font-weight:400 !important; color:var(--primary-color,#5143a6) !important; flex-shrink:0; text-decoration:none;}
  .glowgirl-filter-sidebar .glowgirl-filter-reset:hover {text-decoration:underline;}
  .glowgirl-filter-sidebar .glowgirl-filter-section,
  .glowgirl-filter-sidebar > form,
  .glowgirl-filter-sidebar > div > form,
  .glowgirl-filter-sidebar > div > div > form,
  .glowgirl-filter-sidebar > div > div > div,
  .glowgirl-filter-sidebar > div.bg-white,
  .glowgirl-filter-sidebar > form > div.bg-white,
  .glowgirl-filter-sidebar > div > div.bg-white,
  .glowgirl-filter-sidebar > div > form > div.bg-white {
    border:0 !important; border-radius:0 !important; box-shadow:none !important;
    background:transparent !important; padding:0 !important;
    margin:0 !important;
  }
  .glowgirl-filter-sidebar > form,
  .glowgirl-filter-sidebar > div > form,
  .glowgirl-filter-sidebar > div > div.bg-white,
  .glowgirl-filter-sidebar > div.bg-white,
  .glowgirl-filter-sidebar > form > div.bg-white,
  .glowgirl-filter-sidebar > div > form > div.bg-white {
    border-bottom: 1px solid #e1e1e4 !important;
    padding: 10px 0 12px !important;
  }
  .glowgirl-filter-sidebar > div.space-y-4 {display:block !important;}
  .glowgirl-filter-sidebar h3, .glowgirl-filter-sidebar h4,
  .glowgirl-filter-sidebar legend, .glowgirl-filter-sidebar summary,
  .glowgirl-filter-sidebar .offers-filter-heading {
    text-transform:none !important; letter-spacing:normal !important;
    font-size:14px !important; font-weight:700 !important;
    color:#111827 !important; line-height:1.4;
  }
  .glowgirl-filter-sidebar h3, .glowgirl-filter-sidebar h4,
  .glowgirl-filter-sidebar .offers-filter-heading {margin-bottom: 11px !important;}
  .glowgirl-filter-sidebar label, .glowgirl-filter-sidebar label span,
  .glowgirl-filter-sidebar a:not(.glowgirl-filter-reset),
  .glowgirl-filter-sidebar a:not(.glowgirl-filter-reset) span {
    font-size:13px !important; font-weight:400 !important;
    line-height:1.35 !important; letter-spacing:normal !important;
  }
  .glowgirl-filter-sidebar label {display:flex;align-items:center; gap:8px;cursor:pointer;min-height:22px;}
  .glowgirl-filter-sidebar input[type=radio],
  .glowgirl-filter-sidebar input[type=checkbox] {
    appearance:none; -webkit-appearance:none; width:17px;height:17px;
    min-width:17px; margin:0; border:1px solid #b5b7bc; border-radius:0;
    background:#fff; cursor:pointer; position:relative;
  }
  .glowgirl-filter-sidebar input[type=radio]:checked,
  .glowgirl-filter-sidebar input[type=checkbox]:checked {border-color:var(--primary-color,#5143a6);background:var(--primary-color,#5143a6)}
  .glowgirl-filter-sidebar input[type=radio]:checked::after,
  .glowgirl-filter-sidebar input[type=checkbox]:checked::after {
    content:'';position:absolute;left:5px;top:2px;width:5px;height:9px;
    border:solid white;border-width:0 2px 2px 0;transform:rotate(45deg);
  }
  .glowgirl-filter-sidebar label:has(input:checked),
  .glowgirl-filter-sidebar label:has(input:checked) span,
  .glowgirl-filter-sidebar a:has(.bg-primary) span { color:var(--primary-color,#5143a6) !important; }
  .glowgirl-filter-sidebar a.flex.items-center.justify-between {justify-content:flex-start !important;gap:6px !important;min-height:22px;}
  .glowgirl-filter-sidebar a.flex.items-center.justify-between > div {gap:8px !important;}
  .glowgirl-filter-sidebar a.flex.items-center.justify-between > span:last-child {margin-left:0 !important;font-size:12px !important;}
  .glowgirl-filter-sidebar a.flex.items-center.justify-between span.w-4.h-4 {border-radius:0 !important;border-width:1px !important;}
  .glowgirl-filter-sidebar .glowgirl-filter-toggle {width:100%;display:flex;align-items:center;justify-content:space-between;cursor:pointer;text-align:left;}
  .glowgirl-filter-sidebar .glowgirl-filter-toggle::after {content:'⌃';font-size:20px;font-weight:400;line-height:1;transition:transform .15s;}
  .glowgirl-filter-sidebar .glowgirl-filter-toggle[aria-expanded=false]::after {transform:rotate(180deg)}
  .glowgirl-filter-sidebar .glowgirl-filter-collapsed {display:none !important;}
  .glowgirl-filter-sidebar details {padding:10px 0 12px !important;margin:0 !important;border-bottom:1px solid #e1e1e4 !important;}
  .glowgirl-filter-sidebar details > summary {list-style:none;display:flex;align-items:center;justify-content:space-between;cursor:pointer}
  .glowgirl-filter-sidebar details > summary::-webkit-details-marker {display:none}
  .glowgirl-filter-sidebar details > summary::after {content:'⌃';font-size:20px;font-weight:400;line-height:1}
  .glowgirl-filter-sidebar details:not([open]) > summary::after {transform:rotate(180deg)}
  .glowgirl-filter-sidebar :is(.space-y-2,.space-y-1\.5) > :not([hidden]) + :not([hidden]) {margin-top:6px !important;}
}
</style>
<script>
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('aside.glowgirl-filter-sidebar').forEach(function (aside) {
    // Existing Alpine toggles and native <details> stay in charge of their own state.
    aside.querySelectorAll('h3, h4').forEach(function (heading) {
      if (heading.classList.contains('glowgirl-filter-title') || heading.closest('button, details') || heading.closest('.glowgirl-filter-heading-done')) return;
      var container = heading.parentElement;
      if (!container || !container.querySelector('label, a[href], input')) return;
      if (heading.textContent.trim() === 'Filters' || heading.textContent.trim() === 'Browse') return;
      var contents = Array.from(container.children).filter(function(el){return el !== heading && !['INPUT'].includes(el.tagName)});
      if (!contents.length) return;
      // Never move form inputs; simply hide/show the non-heading children.
      heading.classList.add('glowgirl-filter-toggle');
      heading.setAttribute('role','button'); heading.setAttribute('tabindex','0'); heading.setAttribute('aria-expanded','true');
      container.classList.add('glowgirl-filter-heading-done');
      function toggle(){var show=heading.getAttribute('aria-expanded')==='false';heading.setAttribute('aria-expanded',show?'true':'false');contents.forEach(function(el){el.classList.toggle('glowgirl-filter-collapsed',!show)});}
      heading.addEventListener('click',toggle);
      heading.addEventListener('keydown',function(e){if(e.key==='Enter'||e.key===' '){e.preventDefault();toggle();}});
    });
  });
});
</script>
