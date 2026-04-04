<template>
  <div>
    <router-view v-if="Loading"></router-view>
    <customizer v-if="Loading"></customizer>
  </div>
</template>


<script>
import { mapActions, mapGetters } from "vuex";
import { applyLocaleDirection, getDocumentDirection } from "./utils/language-direction";

export default {
  data() {
    return {
      Loading:false,
    };
  },
  computed: {
    
    ...mapGetters(["getThemeMode","isAuthenticated"]),
    currentLocale() {
      const storeLocale =
        this.$store &&
        this.$store.state &&
        this.$store.state.language &&
        this.$store.state.language.language;
      return storeLocale || this.$i18n.locale || "en";
    },
    themeName() {
      return this.isDarkMode ? "dark-theme" : "";
    },
    isDarkMode() {
      return Boolean(this.getThemeMode && this.getThemeMode.dark);
    },
    direction() {
      const localeDirection = getDocumentDirection(this.currentLocale);
      if (localeDirection === "rtl") {
        return "rtl";
      }
      if (this.getThemeMode.rtl) {
        return "rtl";
      }
      return "ltr";
    },
    directionClass() {
      return this.direction === "rtl" ? "app-dir-rtl" : "app-dir-ltr";
    }
  },
  watch: {
    currentLocale: {
      immediate: true,
      handler(locale) {
        if (locale && this.$i18n.locale !== locale) {
          this.$i18n.locale = locale;
        }
        applyLocaleDirection(locale);
      }
    },
    "$i18n.locale": {
      immediate: true,
      handler(locale) {
        applyLocaleDirection(locale);
      }
    },
    isDarkMode: {
      immediate: true,
      handler(darkEnabled) {
        this.applyThemeClass(darkEnabled);
      }
    },
    $route() {
      this.$nextTick(() => {
        this.applyThemeClass(this.isDarkMode);
      });
    }
  },

  metaInfo() {
    return {
      // if no subcomponents specify a metaInfo.title, this title will be used
      title: "Inventra ERP",
      // all titles will be injected into this template
      titleTemplate: "%s | Inventra ERP",
      bodyAttrs: {
        class: [this.themeName, this.directionClass],
        dir: this.direction
      },
      htmlAttrs: {
        dir: this.direction,
        lang: this.currentLocale
      },
      
    };
  },
methods:{
    ...mapActions([
      "refreshUserPermissions",
    ]),
    applyThemeClass(darkEnabled) {
      if (typeof document === "undefined" || !document.body) {
        return;
      }
      document.body.classList.toggle("dark-theme", Boolean(darkEnabled));
    },
    
},

 beforeMount() {
    // if(this.isAuthenticated){
        this.refreshUserPermissions();
        setTimeout(() => this.Loading= true, 300);
    // }
    // else{
    //   setTimeout(() => this.Loading= true, 300);
    // }
  }

};
</script>
