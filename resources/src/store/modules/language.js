import Vue from '../../compat';
import VueLocalStorage from 'vue-localstorage';
import Languages from '../../translations';
import { applyLocaleDirection } from "../../utils/language-direction";

Vue.use(VueLocalStorage);
const supportedLanguages = Object.getOwnPropertyNames(Languages);
const supportedLanguagesMap = supportedLanguages.reduce((map, language) => {
  map[language.toLowerCase()] = language;
  return map;
}, {});

const localeAliases = {
  ps: "pa",
  prs: "fa",
  dari: "fa",
  pashto: "pa",
  "fa-af": "fa",
  "ps-af": "pa",
  "pa-af": "pa",
};

const fallbackLanguage = "en";

function normalizeLanguageKey(value) {
  const normalizedValue = String(value).trim().toLowerCase().replace(/_/g, "-");
  return localeAliases[normalizedValue] || normalizedValue;
}

function resolveLanguage(value) {
  if (!value) {
    return fallbackLanguage;
  }

  const normalizedValue = normalizeLanguageKey(value);
  const baseValue = normalizeLanguageKey(normalizedValue.split("-")[0]);
  return supportedLanguagesMap[normalizedValue] || supportedLanguagesMap[baseValue] || fallbackLanguage;
}

function resolveSupportedLanguage(value) {
  if (!value) {
    return null;
  }

  const normalizedValue = normalizeLanguageKey(value);
  const baseValue = normalizeLanguageKey(normalizedValue.split("-")[0]);
  return supportedLanguagesMap[normalizedValue] || supportedLanguagesMap[baseValue] || null;
}

export default {
  namespaced: true,
  state: {
    language: resolveLanguage(Vue.localStorage.get('language')),
  },
  mutations: {
    SET_LANGUAGE(state, lang) {
      Vue.localStorage.set('language', lang);
      state.language = lang;
      applyLocaleDirection(lang);
    },
  },
  actions: {
    setLanguage({ commit }, languages) {
      if (typeof languages === 'string') {
        const selectedLanguage = resolveLanguage(languages);
        commit('SET_LANGUAGE', selectedLanguage);
        return selectedLanguage;
      }

      const browserLanguages = Array.isArray(languages) ? languages : [];
      const selectedLanguage = browserLanguages
        .map(resolveSupportedLanguage)
        .find(Boolean) || fallbackLanguage;

      commit('SET_LANGUAGE', selectedLanguage);
      return selectedLanguage;
    },
  },
};
