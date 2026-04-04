const THEME_MODE_STORAGE_KEY = "inventra_theme_dark";

function readInitialDarkMode() {
  try {
    if (typeof window === "undefined" || !window.localStorage) {
      return false;
    }
    const savedValue = window.localStorage.getItem(THEME_MODE_STORAGE_KEY);
    if (savedValue === null) {
      return false;
    }
    return savedValue === "1" || savedValue === "true";
  } catch (error) {
    return false;
  }
}

function persistDarkMode(darkEnabled) {
  try {
    if (typeof window === "undefined" || !window.localStorage) {
      return;
    }
    window.localStorage.setItem(
      THEME_MODE_STORAGE_KEY,
      darkEnabled ? "1" : "0"
    );
  } catch (error) {
    // Ignore persistence failures (private mode, disabled storage, etc.).
  }
}

const initialDarkMode = readInitialDarkMode();

const state = {
  themeMode: {
    dark: initialDarkMode,
    light: !initialDarkMode,
    semi_dark: false,
    theme_color: 'lite-purple',
    layout: 'large-sidebar',
    rtl: false,
  },
};

const getters = {
  getThemeMode: (state) => state.themeMode,
};


const actions = {
  changeThemeMode({ commit }) {
    commit('toggleThemeMode');
  },
  setThemeMode({ commit }, darkEnabled) {
    commit('setThemeMode', darkEnabled);
  },
  changeThemeLayout({ commit }, data) {
    commit('toggleThemeLayout', data);
  },
  changeThemeRtl({ commit }) {
    commit('toggleThemeRtl');
  },
};


const mutations = {
  toggleThemeMode: (state) => {
    const darkEnabled = !state.themeMode.dark;
    state.themeMode = {
      ...state.themeMode,
      dark: darkEnabled,
      light: !darkEnabled,
    };
    persistDarkMode(darkEnabled);
  },
  setThemeMode: (state, darkEnabled) => {
    const normalizedDarkEnabled = Boolean(darkEnabled);
    state.themeMode = {
      ...state.themeMode,
      dark: normalizedDarkEnabled,
      light: !normalizedDarkEnabled,
    };
    persistDarkMode(normalizedDarkEnabled);
  },
  toggleThemeLayout(state, data) {
    state.themeMode = {
      ...state.themeMode,
      layout: data,
    };
  },
  toggleThemeRtl(state) {
    state.themeMode = {
      ...state.themeMode,
      rtl: !state.themeMode.rtl,
    };
  },
};


export default {
  state,
  getters,
  actions,
  mutations,
};
