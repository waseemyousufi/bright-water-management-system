const RTL_LOCALES = ["ar", "fa", "pa", "ps", "prs"];

function normalizeLocale(locale) {
  if (!locale) {
    return "en";
  }

  return String(locale).trim().toLowerCase();
}

function getBaseLocale(locale) {
  return normalizeLocale(locale).split("-")[0];
}

export function isRtlLocale(locale) {
  return RTL_LOCALES.includes(getBaseLocale(locale));
}

export function getDocumentDirection(locale) {
  return isRtlLocale(locale) ? "rtl" : "ltr";
}

export function applyLocaleDirection(locale) {
  if (typeof document === "undefined") {
    return getDocumentDirection(locale);
  }

  const normalizedLocale = normalizeLocale(locale);
  const direction = getDocumentDirection(normalizedLocale);

  document.documentElement.setAttribute("lang", normalizedLocale);
  document.documentElement.setAttribute("dir", direction);
  document.documentElement.style.direction = direction;

  if (document.body) {
    document.body.setAttribute("dir", direction);
    document.body.style.direction = direction;
    document.body.style.textAlign = direction === "rtl" ? "right" : "left";
    document.body.classList.remove(
      "text-left",
      "text-right",
      "app-dir-rtl",
      "app-dir-ltr"
    );
    document.body.classList.add(direction === "rtl" ? "app-dir-rtl" : "app-dir-ltr");
  }

  return direction;
}
