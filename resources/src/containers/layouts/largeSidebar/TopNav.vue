<template>
  <div class="main-header">
    

    <div class="header-spacer"></div>




    <div class="header-part-right">
      <!-- <validation-provider name="to currency" :rules="{ required: true }" v-slot="validationContext"> -->


      <!-- <v-select :placeholder="$t('Choose_Currency')" v-model="selectedCurrency" class="mr-2"
        style="width: 200px;" :options="currencies.map(currency => ({ label: currency.name, value: currency.id }))"
        @input="handleChange"></v-select> -->
      <!-- <b-form-invalid-feedback id="Code-feedback">{{ validationContext.errors[0] }}</b-form-invalid-feedback> -->


      <!-- </validation-provider> -->
      <button
        v-if="currentUserPermissions && currentUserPermissions.includes('Pos_view')"
        type="button"
        class="btn btn-outline-primary tn-sm btn-rounded header-pos-link"
        style="position: relative; z-index: 2; pointer-events: auto"
        @click="goToPos"
      >
        <span class="ul-btn__text ml-1">POS</span>
      </button>
      <!-- Full screen toggle -->
      <i class="i-Full-Screen header-icon d-none d-sm-inline-block" @click="handleFullScreen"></i>
      <!-- Grid menu Dropdown -->

      <div class="dropdown header-dropdown">
        <b-dropdown id="dropdown" text="Dropdown Button" class="header-menu-dropdown d-none d-md-block"
          toggle-class="text-decoration-none" no-caret variant="link">
          <template v-slot:button-content>
            <i class="i-Globe text-muted header-icon" role="button" id="dropdownMenuButton" data-toggle="dropdown"
              aria-haspopup="true" aria-expanded="false"></i>
          </template>
          <vue-perfect-scrollbar :settings="{ suppressScrollX: true, wheelPropagation: false }" ref="myData"
            class="dropdown-menu-right rtl-ps-none notification-dropdown ps scroll">
            <div class="menu-icon-grid">
              <a @click="SetLocal('en')">
                English
              </a>
              <a @click="SetLocal('fa')">
                Dari
              </a>
              <a @click="SetLocal('pa')">
                Pashto
              </a>
              <!-- <a @click="SetLocal('fr')">
                <i title="fr" class="flag-icon flag-icon-squared flag-icon-fr"></i>
                <span class="title-lang">French</span>
              </a>
              <a @click="SetLocal('ar')">
                <i title="sa" class="flag-icon flag-icon-squared flag-icon-sa"></i>
                <span class="title-lang">Arabic</span>
              </a>
              <a @click="SetLocal('tur')">
                <i title="sa" class="flag-icon flag-icon-squared flag-icon-tr"></i>
                <span class="title-lang">Turkish</span>
              </a>

              <a @click="SetLocal('sm_ch')">
                <i title="sa" class="flag-icon flag-icon-squared flag-icon-cn"></i>
                <span class="title-lang">Simplified Chinese</span>
              </a>

              <a @click="SetLocal('thai')">
                <i title="sa" class="flag-icon flag-icon-squared flag-icon-th"></i>
                <span class="title-lang">Thaï</span>
              </a>

              <a @click="SetLocal('hn')">
                <i title="sa" class="flag-icon flag-icon-squared flag-icon-in"></i>
                <span class="title-lang">Hindi</span>
              </a>

              <a @click="SetLocal('de')">
                <i title="de" class="flag-icon flag-icon-squared flag-icon-de"></i>
                <span class="title-lang">German</span>
              </a>
              <a @click="SetLocal('es')">
                <i title="es" class="flag-icon flag-icon-squared flag-icon-es"></i>
                <span class="title-lang">Spanish</span>
              </a>
              <a @click="SetLocal('it')">
                <i title="it" class="flag-icon flag-icon-squared flag-icon-it"></i>
                <span class="title-lang">Italien</span>
              </a>
              <a @click="SetLocal('Ind')">
                <i title="sa" class="flag-icon flag-icon-squared flag-icon-id"></i>
                <span class="title-lang">Indonesian</span>
              </a>

              <a @click="SetLocal('tr_ch')">
                <i title="sa" class="flag-icon flag-icon-squared flag-icon-cn"></i>
                <span class="title-lang">Traditional Chinese</span>
              </a>

              <a @click="SetLocal('ru')">
                <i title="sa" class="flag-icon flag-icon-squared flag-icon-ru"></i>
                <span class="title-lang">Russian</span>
              </a>

              <a @click="SetLocal('vn')">
                <i title="sa" class="flag-icon flag-icon-squared flag-icon-vn"></i>
                <span class="title-lang">Vietnamese</span>
              </a>

              <a @click="SetLocal('kr')">
                <i title="sa" class="flag-icon flag-icon-squared flag-icon-kr"></i>
                <span class="title-lang">Korean</span>
              </a>

              <a @click="SetLocal('ba')">
                <i title="sa" class="flag-icon flag-icon-squared flag-icon-bd"></i>
                <span class="title-lang">Bangla</span>
              </a>

              <a @click="SetLocal('br')">
                <i title="pt" class="flag-icon flag-icon-squared flag-icon-pt"></i>
                <span class="title-lang">Portuguese</span>
              </a> -->

            </div>
          </vue-perfect-scrollbar>
        </b-dropdown>
      </div>
      <!-- Notificaiton -->
      <div class="dropdown header-dropdown">
        <b-dropdown id="dropdown-notifications" text="Dropdown Button" class="header-menu-dropdown badge-top-container d-none d-sm-inline-block"
          toggle-class="text-decoration-none" no-caret variant="link" @show="openNotificationsModal">
          <template v-slot:button-content>
            <span class="badge badge-primary" v-if="notifs_alert > 0">{{ notifs_alert }}</span>
            <i class="i-Bell text-muted header-icon"></i>
          </template>
          <!-- Notification dropdown -->
          <vue-perfect-scrollbar :settings="{ suppressScrollX: true, wheelPropagation: false }"
            :class="{ open: getSideBarToggleProperties.isSideNavOpen }" ref="myData"
            class="dropdown-menu-right rtl-ps-none notification-dropdown ps scroll">
            <div class="dropdown-item d-flex" v-if="notifs_alert > 0">
              <div class="notification-icon">
                <i class="i-Bell text-primary mr-1"></i>
              </div>
              <div class="notification-details flex-grow-1"
                v-if="currentUserPermissions && currentUserPermissions.includes('Reports_quantity_alerts')">
                <router-link tag="a" to="/app/reports/quantity_alerts">
                  <p class="text-small text-muted m-0">
                    {{ notifs_alert }} {{ $t('ProductQuantityAlerts') }}
                  </p>
                </router-link>
              </div>
            </div>

          </vue-perfect-scrollbar>
        </b-dropdown>
      </div>
      <!-- Notificaiton End -->

      <!-- User avatar dropdown -->
      <div class="dropdown header-dropdown">
        <b-dropdown id="dropdown-user-menu" text="Dropdown Button" class="header-menu-dropdown user header-user-dropdown align-self-end d-md-block"
          toggle-class="text-decoration-none" no-caret variant="link" menu-class="dropdown-menu-right">
          <template v-slot:button-content>
            <img :src="'/images/avatar/' + currentUser.avatar" id="userDropdown" alt data-toggle="dropdown"
              aria-haspopup="true" aria-expanded="false">
          </template>

          <b-dropdown-header class="dropdown-header">
            <i class="i-Lock-User mr-1"></i> <span>{{ currentUser.username }}</span>
          </b-dropdown-header>
          <b-dropdown-item :to="{ path: '/app/profile' }">{{ $t('profil') }}</b-dropdown-item>
          <b-dropdown-item
            v-if="currentUserPermissions && currentUserPermissions.includes('setting_system')"
            :to="{ path: '/app/settings/System_settings' }"
          >{{ $t('Settings') }}</b-dropdown-item>
          <b-dropdown-item @click="logoutUser">{{ $t('logout') }}</b-dropdown-item>
        </b-dropdown>
      </div>
    </div>
  </div>

  <!-- header top menu end -->
  <b-modal id="notifications-modal" size="lg" hide-footer :title="$t('ProductQuantityAlerts')">
    <div v-if="notificationsLoading" class="loading_page spinner spinner-primary mr-3"></div>
    <div v-else>
      <div v-if="notificationsError" class="text-danger mb-2">
        {{ notificationsError }}
      </div>
      <div v-if="notificationItems.length === 0" class="text-muted">
        No notifications to show.
      </div>
      <div v-else class="table-responsive">
        <table class="table table-sm table-hover mb-0">
          <thead>
            <tr>
              <th>{{ $t('ProductCode') }}</th>
              <th>{{ $t('ProductName') }}</th>
              <th>{{ $t('warehouse') }}</th>
              <th>{{ $t('Quantity') }}</th>
              <th>{{ $t('AlertQuantity') }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(item, index) in notificationItems" :key="index">
              <td>{{ item.code }}</td>
              <td>{{ item.name }}</td>
              <td>{{ item.warehouse }}</td>
              <td>{{ item.quantity }}</td>
              <td>{{ item.stock_alert }}</td>
            </tr>
          </tbody>
        </table>
        <div class="text-muted mt-2" v-if="notificationsTotal > notificationItems.length">
          Showing {{ notificationItems.length }} of {{ notificationsTotal }} alerts.
        </div>
      </div>
    </div>
  </b-modal>
</template>
<script>
import Util from "./../../../utils";
// import Sidebar from "./Sidebar.vue";
import { isMobile } from "mobile-device-detect";
import { mapGetters, mapActions } from "vuex";
// import { setTimeout } from 'timers';
import FlagIcon from "vue-flag-icon";

export default {
  components: {
    FlagIcon
  },

  data() {

    return {
      currencies: [],
      selectedCurrency: {label:'', value:''},
      langs: [
        "en",
        'fa',
        'pa'
        // "fr",
        // "ar",
        // "de",
        // "es",
        // "it",
        // "Ind",
        // "thai",
        // "tr_ch",
        // "sm_ch",
        // "tur",
        // "ru",
        // "hn",
        // "vn",
        // "kr",
        // "ba",
        // "br",
      ],

      isDisplay: true,
      isStyle: true,
      isSearchOpen: false,
      isMouseOnMegaMenu: true,
      isMegaMenuOpen: false,
      is_Load: false,
      notificationsLoading: false,
      notificationsError: "",
      notificationItems: [],
      notificationsTotal: 0,

    };
  },

  computed: {

    ...mapGetters([
      "currentUser",
      "getSideBarToggleProperties",
      "currentUserPermissions",
      "notifs_alert",
    ]),


  },

  methods: {

    ...mapActions([
      "changeSecondarySidebarProperties",
      "changeSidebarProperties",
      "changeThemeMode",
      "logout",
    ]),
    // ------------------------get currency start here----------------------------------------
    getCurrency() {
      axios.get('getCurrency')
        .then(response => {
          this.currencies = response.data.currencies;
          let filteredCurrency = response.data.currencies.filter(item=>item.current_currency==true)[0];

          this.selectedCurrency.label = filteredCurrency.name
          this.selectedCurrency.value = filteredCurrency.id

          // console.log(this.selectedCurrency);


        }).catch(error => {
          this.makeToast("danger", this.$t("InvalidData"), this.$t("Failed"));
        })
    },


    logoutUser() {
      this.$store.dispatch("logout");
    },

    async SetLocal(locale) {
      const selectedLanguage = await this.$store.dispatch("language/setLanguage", locale);
      this.$i18n.locale = selectedLanguage;
      Fire.$emit("ChangeLanguage");
    },

    handleFullScreen() {
      Util.toggleFullScreen();
    },

    goToPos() {
      if (this.$route.path !== "/app/pos") {
        this.$router.push("/app/pos").catch(() => {});
      }
    },
    logoutUser() {
      this.logout();
    },
    openNotificationsModal(bvEvent) {
      if (bvEvent && typeof bvEvent.preventDefault === "function") {
        bvEvent.preventDefault();
      }
      this.fetchNotifications();
      this.$bvModal.show("notifications-modal");
    },
    fetchNotifications() {
      this.notificationsLoading = true;
      this.notificationsError = "";
      axios
        .get("get_products_stock_alerts?page=1&warehouse=&limit=200")
        .then((response) => {
          const payload = response && response.data ? response.data : {};
          const products = payload.products || [];
          const items = Array.isArray(products)
            ? products
            : Array.isArray(products.data)
            ? products.data
            : [];
          this.notificationItems = items;
          this.notificationsTotal =
            products && typeof products.total === "number"
              ? products.total
              : items.length;
        })
        .catch(() => {
          this.notificationItems = [];
          this.notificationsTotal = 0;
          this.notificationsError = "Failed to load notifications.";
        })
        .finally(() => {
          this.notificationsLoading = false;
        });
    },

    closeMegaMenu() {
      this.isMegaMenuOpen = false;
    },
    toggleMegaMenu() {
      this.isMegaMenuOpen = !this.isMegaMenuOpen;
    },
    toggleSearch() {
      this.isSearchOpen = !this.isSearchOpen;
    },

    sideBarToggle(el) {
      if (
        this.getSideBarToggleProperties.isSideNavOpen &&
        this.getSideBarToggleProperties.isSecondarySideNavOpen &&
        isMobile
      ) {
        this.changeSidebarProperties();
        this.changeSecondarySidebarProperties();
      } else if (
        this.getSideBarToggleProperties.isSideNavOpen &&
        this.getSideBarToggleProperties.isSecondarySideNavOpen
      ) {
        this.changeSecondarySidebarProperties();
      } else if (this.getSideBarToggleProperties.isSideNavOpen) {
        this.changeSidebarProperties();
      } else if (
        !this.getSideBarToggleProperties.isSideNavOpen &&
        !this.getSideBarToggleProperties.isSecondarySideNavOpen &&
        !this.getSideBarToggleProperties.isActiveSecondarySideNav
      ) {
        this.changeSidebarProperties();
      } else if (
        !this.getSideBarToggleProperties.isSideNavOpen &&
        !this.getSideBarToggleProperties.isSecondarySideNavOpen
      ) {

        this.changeSidebarProperties();
        this.changeSecondarySidebarProperties();
      }
    },
    handleChange() {
      this.changeCurrentCurrency();

    },
    changeCurrentCurrency() {
      axios.post('changeCurrentCurrency ', {
        currentCurrency: this.selectedCurrency

      })
        .then(response => {
          this.getCurrency()
          this.makeToast("success", this.$t("Success"), this.$t("Currency_changed"));
          window.location.reload();
        }).catch(error => {
          this.makeToast("danger", this.$t("InvalidData"), this.$t("Failed"));
        })

    },
     //------ Toast
     makeToast(variant, msg, title) {
      this.$root.$bvToast.toast(msg, {
        title: title,
        variant: variant,
        solid: true
      });
    },
  },
  created: function () {
    this.getCurrency()

  }
};
</script>

<style scoped>
:deep(#dropdown .menu-icon-grid) {
  width: auto;
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding: 0.25rem 0.5rem;
}

:deep(#dropdown .menu-icon-grid > a) {
  width: auto;
  padding: 0.35rem 0.5rem;
  display: flex;
  align-items: center;
  justify-content: flex-start;
}

:deep(#dropdown .menu-icon-grid i) {
  display: none !important;
}

:deep(#dropdown .menu-icon-grid > a:hover) {
  background: rgba(255, 255, 255, 0.12) !important;
  color: inherit;
}
</style>
