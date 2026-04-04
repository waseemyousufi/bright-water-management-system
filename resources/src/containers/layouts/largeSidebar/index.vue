<template>
  <div
    class="app-admin-wrap"
    :class="{
      'sidebar-collapsed': isSidebarCollapsed,
      'sidebar-mobile-open': isMobileOpen,
      'has-secondary': showSecondary,
      'theme-dark': isDarkMode,
      'create-edit-route': isCreateOrEditRoute
    }"
  > 
    <!-- Top Navigation -->
    <top-nav
      @toggle-sidebar="toggleSidebar"
      :is-collapsed="isSidebarCollapsed"
    />

    <!-- Sidebar Component -->
    <sidebar
      ref="sidebar"
      v-model:is-collapsed="isSidebarCollapsed"
      v-model:is-mobile-open="isMobileOpen"
      @collapse-changed="onCollapseChanged"
    />

    <!-- Main Content Area -->
    <main
      class="main-content"
      :style="mainContentStyle"
    >
      <div class="main-content-inner">
        <!-- Router View -->
        <router-view />

        <!-- Footer -->
        <app-footer />
      </div>
    </main>

    <!-- Overlay for mobile -->
    <div
      class="layout-overlay"
      :class="{ active: isMobileOpen }"
      @click="closeMobileSidebar"
    ></div>
  </div>
</template>

<script>
import Sidebar from "./Sidebar.vue";
import TopNav from "./TopNav.vue";
import appFooter from "../common/footer.vue";
import { mapGetters, mapActions } from "vuex";
import { getDocumentDirection } from "../../../utils/language-direction";

export default {
  name: 'AdminLayout',

  components: {
    Sidebar,
    TopNav,
    appFooter,
  },

  data() {
    return {
      // reduced default widths for a slimmer sidebar
      isSidebarCollapsed: false,
      isMobileOpen: false,
      showSecondary: false,
      viewportWidth: typeof window !== "undefined" ? window.innerWidth : 1200,
      sidebarWidth: 220,   // changed from 280 -> 220
      collapsedWidth: 64,  // changed from 80 -> 64
      secondaryWidth: 200, // changed from 240 -> 200
    };
  },

  computed: {
    ...mapGetters(["getSideBarToggleProperties", "currentUser", "getThemeMode"]),

    isDarkMode() {
      return Boolean(this.getThemeMode && this.getThemeMode.dark);
    },

    isCreateOrEditRoute() {
      const path = (this.$route && this.$route.path ? this.$route.path : "").toLowerCase();
      return path.includes("/create") || path.includes("/edit");
    },

    isRtl() {
      const currentLocale = this.$i18n ? this.$i18n.locale : "en";
      return getDocumentDirection(currentLocale) === "rtl";
    },

    isMobileViewport() {
      return this.viewportWidth <= 991.98;
    },

    mainContentStyle() {
      if (this.isMobileViewport) {
        return {
          marginInlineStart: "0px",
          marginLeft: "0px",
          marginRight: "0px",
          width: "100%",
          maxWidth: "100%",
        };
      }

      // Keep main content offset from the sidebar using logical properties.
      let sidebarOffset = this.sidebarWidth;

      if (this.isSidebarCollapsed) {
        sidebarOffset = this.collapsedWidth;
      }

      // Add secondary sidebar width if open
      if (this.showSecondary && !this.isSidebarCollapsed) {
        sidebarOffset += this.secondaryWidth;
      }

      if (sidebarOffset >= this.viewportWidth) {
        return {
          marginInlineStart: "0px",
          marginLeft: "0px",
          marginRight: "0px",
          width: "100%",
          maxWidth: "100%",
        };
      }

      const contentWidth = Math.max(this.viewportWidth - sidebarOffset, 0);

      return {
        marginInlineStart: `${sidebarOffset}px`,
        marginLeft: this.isRtl ? "0px" : `${sidebarOffset}px`,
        marginRight: this.isRtl ? `${sidebarOffset}px` : "0px",
        width: `${contentWidth}px`,
        maxWidth: `${contentWidth}px`,
      };
    },

    showBreadcrumb() {
      return this.$route.path !== '/app/dashboard';
    },

    breadcrumbItems() {
      const path = this.$route.path;
      const segments = path.split('/').filter(Boolean);
      const items = [{ text: 'Home', to: '/app/dashboard' }];

      let currentPath = '';
      segments.forEach((segment, index) => {
        currentPath += `/${segment}`;
        if (index > 0) { // Skip 'app'
          items.push({
            text: this.formatBreadcrumbText(segment),
            to: index === segments.length - 1 ? null : currentPath,
            active: index === segments.length - 1
          });
        }
      });

      return items;
    },

    pageTitle() {
      const routeName = this.$route.name;
      if (!routeName) {
        return this.$t('Dashboard');
      }
      if (routeName === 'store_product') {
        return '';
      }
      if (routeName === 'store_purchase') {
        return '';
      }
      if (routeName === 'store_expense') {
        return '';
      }
      return this.$t(routeName);
    }
  },

  watch: {
    '$route'() {
      // Close mobile sidebar on route change
      if (this.isMobileOpen) {
        this.isMobileOpen = false;
      }
    }
  },

  mounted() {
    // Listen for sidebar secondary state changes
    this.$root.$on('sidebar-secondary-changed', this.onSecondaryChanged);

    // Handle window resize
    window.addEventListener('resize', this.handleResize);
    this.handleResize();
  },

  beforeDestroy() {
    this.$root.$off('sidebar-secondary-changed', this.onSecondaryChanged);
    window.removeEventListener('resize', this.handleResize);
  },

  methods: {
    ...mapActions(["changeSidebarProperties"]),

    toggleSidebar() {
      if (window.innerWidth <= 992) {
        this.isMobileOpen = !this.isMobileOpen;
      } else {
        this.isSidebarCollapsed = !this.isSidebarCollapsed;
      }
    },

    closeMobileSidebar() {
      this.isMobileOpen = false;
    },

    onCollapseChanged(collapsed) {
      this.isSidebarCollapsed = collapsed;
    },

    onSecondaryChanged(show) {
      this.showSecondary = show;
    },

    handleResize() {
      this.viewportWidth = window.innerWidth;

      // Auto-collapse on medium screens (keeps UX consistent)
      if (window.innerWidth <= 1200 && window.innerWidth > 992) {
        if (!this.isSidebarCollapsed) {
          this.isSidebarCollapsed = true;
        }
      }

      // Close mobile on large screens
      if (window.innerWidth > 992 && this.isMobileOpen) {
        this.isMobileOpen = false;
      }
    },

    formatBreadcrumbText(text) {
      return text
        .replace(/([A-Z])/g, ' $1')
        .replace(/^./, str => str.toUpperCase())
        .replace(/-/g, ' ');
    }
  }
};
</script>

<style lang="scss" scoped>
.app-admin-wrap {
  --layout-bg: var(--app-bg);
  --layout-header-bg: var(--header-surface);
  --layout-title-color: var(--app-text);
  --layout-border-color: var(--app-border);

  min-height: 100vh;
  position: relative;
  background: var(--layout-bg);
  overflow-x: hidden;

  // Top Navigation Adjustments
  :deep(.main-header) {
    position: fixed;
    top: 0;
    inset-inline-start: 220px; /* updated */
    inset-inline-end: 0;
    width: auto;
    height: 72px;
    z-index: 1030;
    transition: inset-inline-start 0.22s cubic-bezier(0.4, 0, 0.2, 1);
    background: var(--layout-header-bg);
    border-bottom: 1px solid var(--layout-border-color);
    box-shadow: var(--app-shadow-sm);
    backdrop-filter: blur(22px);

    @media (max-width: 991.98px) {
      inset-inline-start: 0;
      width: 100%;
      border-radius: 0;
    }
  }

  &.sidebar-collapsed {
    :deep(.main-header) {
      inset-inline-start: 64px; /* updated */
      width: auto;
    }
  }

  &.has-secondary {
    :deep(.main-header) {
      inset-inline-start: 420px; // 220 + 200
      width: auto;
    }
  }

  &.sidebar-collapsed.has-secondary {
    :deep(.main-header) {
      inset-inline-start: 64px; // No secondary when collapsed
      width: auto;
    }
  }

  &.theme-dark {
    --layout-bg: var(--app-bg);
    --layout-header-bg: var(--header-surface);
    --layout-title-color: var(--app-text);
    --layout-border-color: var(--app-border);
  }

  &.theme-dark.create-edit-route {
    :deep(.v-select .vs__dropdown-toggle),
    :deep(.v-select .vs__dropdown-menu),
    :deep(select.form-control),
    :deep(.custom-select),
    :deep(.multiselect__tags),
    :deep(.multiselect__single),
    :deep(.multiselect__input),
    :deep(.multiselect__content-wrapper) {
      border-color: #374151 !important;
      border-width: 1px !important;
      background-color: #111827;
      color: #e5e7eb;
    }

    :deep(.v-select .vs__search),
    :deep(.v-select .vs__selected),
    :deep(.multiselect__input),
    :deep(.multiselect__single) {
      color: #e5e7eb !important;
    }

    :deep(.v-select .vs__open-indicator),
    :deep(.v-select .vs__clear) {
      fill: #94a3b8;
    }

    :deep(.custom-select:focus),
    :deep(select.form-control:focus),
    :deep(.v-select.vs--open .vs__dropdown-toggle),
    :deep(.v-select .vs__dropdown-toggle:focus-within),
    :deep(.multiselect--active .multiselect__tags) {
      border-color: rgba(129, 140, 248, 0.54) !important;
      box-shadow: 0 0 0 0.16rem rgba(129, 140, 248, 0.16) !important;
    }

    :deep(.v-select .vs__dropdown-option) {
      background-color: #111827;
      color: #e5e7eb;
    }

    :deep(.v-select .vs__dropdown-option--highlight),
    :deep(.v-select .vs__dropdown-option--selected) {
      background-color: #1f2937;
      color: #ffffff;
    }
  }
}

// Main Content Area
.main-content {
  min-height: 100vh;
  padding-top: 76px;
  transition: margin-inline-start 0.22s cubic-bezier(0.4, 0, 0.2, 1),
              width 0.22s cubic-bezier(0.4, 0, 0.2, 1);
  position: relative;
  z-index: auto;
  width: auto;
  max-width: 100%;
  min-width: 0;
  box-sizing: border-box;

  :deep(.main-content) {
    margin-top: 0 !important;
    padding-top: 0 !important;
  }

  :deep(.breadcrumb) {
    margin-top: 1.35rem !important;
    margin-bottom: 1rem !important;
    padding-top: 0 !important;
  }

  :deep(.separator-breadcrumb) {
    margin: 0 !important;
    display: none !important;
  }

  .main-content-inner {
    padding: 0 1.25rem 1.5rem;
    min-height: calc(100vh - 76px);
    display: flex;
    flex-direction: column;
    width: 100%;
    max-width: 100%;
    min-width: 0;
  }

  @media (max-width: 991.98px) {
    margin-inline-start: 0 !important;
    margin-left: 0 !important;
    margin-right: 0 !important;
    width: 100% !important;
  }
}

// Content Header
.content-header {
  margin-top: 0;
  margin-bottom: 0;
  padding-bottom: 0;
  border-bottom: 1px solid rgba(0, 0, 0, 0);

  .content-header-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.4rem;
  }

  .content-header-left {
    display: flex;
    align-items: center;
    gap: 0.35rem;
    min-width: 0;
  }

  .page-title-inline {
    font-size: 1rem;
    font-weight: 700;
    color: var(--layout-title-color);
    margin: 0;
    white-space: nowrap;
    line-height: 1.2;
  }

  .content-header-icon {
    color: var(--app-primary);
    font-size: 1rem;
    flex-shrink: 0;
    width: 2rem;
    height: 2rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 999px;
    background: rgba(79, 70, 229, 0.1);
  }
}

// Page Transitions
.page-enter-active,
.page-leave-active {
  transition: opacity 0.18s ease, transform 0.18s ease;
}

.page-enter {
  opacity: 0;
  transform: translateY(8px);
}

.page-leave-to {
  opacity: 0;
  transform: translateY(-8px);
}

// Mobile Overlay
.layout-overlay {
  position: fixed;
  top: 0;
  inset-inline-start: 0;
  width: 100%;
  height: 100%;
  background: rgba(15, 23, 42, 0.34);
  backdrop-filter: blur(8px);
  z-index: 1025;
  opacity: 0;
  visibility: hidden;
  transition: all 0.22s ease;

  &.active {
    opacity: 1;
    visibility: visible;
  }

  @media (min-width: 992px) {
    display: none;
  }
}

// Responsive Adjustments
@media (max-width: 767.98px) {
  .main-content {
    .main-content-inner {
      padding: 0 0.9rem 1.1rem;
    }

    .content-header {
      .page-title {
        font-size: 1.15rem;
      }
    }
  }
}

// Print Styles
@media print {
  .app-admin-wrap {
    :deep(.sidebar-container),
    :deep(.top-nav),
    .layout-overlay {
      display: none !important;
    }

    .main-content {
      margin-inline-start: 0 !important;
      width: 100% !important;
      padding-top: 0;
    }
  }
}
</style>
