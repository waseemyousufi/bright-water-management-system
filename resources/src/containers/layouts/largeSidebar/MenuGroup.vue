<template>
  <div v-if="hasPermission" class="menu-group">
    <div
      class="group-header"
      :class="{ active: isActive, collapsed: isCollapsed }"
      @click="$emit('toggle')"
    >
      <div class="group-icon">
        <b-icon :icon="icon"></b-icon>
      </div>
      <span class="group-label" v-show="!isCollapsed">{{ label }}</span>
      <b-icon
        v-show="!isCollapsed"
        :icon="arrowIcon"
        class="group-arrow"
      ></b-icon>
    </div>

    <div v-show="isExpanded" class="group-content">
      <div class="submenu-list">
        <slot></slot>
      </div>
    </div>
  </div>
</template>

<script>
import { getDocumentDirection } from "../../../utils/language-direction";

export default {
  name: 'MenuGroup',
  props: {
    icon: String,
    label: String,
    isActive: Boolean,
    isCollapsed: Boolean,
    hasPermission: Boolean
  },
  computed: {
    isExpanded() {
      return this.isActive && !this.isCollapsed;
    },
    arrowIcon() {
      if (this.isActive) {
        return "chevron-down";
      }
      const currentLocale = this.$i18n ? this.$i18n.locale : "en";
      return getDocumentDirection(currentLocale) === "rtl"
        ? "chevron-left"
        : "chevron-right";
    }
  }
}
</script>

<style lang="scss" scoped>
.menu-group {
  margin: 0.25rem 0;
}

/* Group header - tightened for compact look */
.group-header {
  display: flex;
  align-items: center;
  padding: 0.7rem 0.8rem;
  margin: 0 0.35rem;
  border-radius: 14px;
  cursor: pointer;
  transition: all 0.14s ease;
  color: var(--sidebar-text-muted);
  position: relative;

  &:hover {
    color: var(--sidebar-text);
    background: var(--sidebar-surface-strong);
  }

  &.active {
    color: var(--sidebar-text);
    background: rgba(196, 181, 253, 0.14);

    &::before {
      content: '';
      position: absolute;
      inset-inline-start: 0;
      top: 50%;
      transform: translateY(-50%);
      width: 3px;
      height: 16px;
      background: #c4b5fd;
      border-radius: 0 4px 4px 0;
    }
  }

  &.collapsed {
    justify-content: center;
    padding: 0.7rem;

    &.active {
      background: var(--app-gradient);
    }
  }

  .group-icon {
    font-size: 1.05rem;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 22px;
  }

  .group-label {
    margin-inline-start: 0.6rem;
    font-size: 0.87rem;
    font-weight: 600;
    flex: 1;
    white-space: nowrap;
  }

  .group-arrow {
    font-size: 0.78rem;
    transition: transform 0.18s ease;
    color: var(--sidebar-text-muted);
  }
}

.submenu-list {
  padding: 0.4rem 0;
  padding-inline-start: 1.1rem;
  margin: 0 0.35rem;
  border-inline-start: 2px solid rgba(196, 181, 253, 0.18);
  margin-inline-start: 1rem;
}

:deep([dir="rtl"]) .group-header.active::before {
  border-radius: 4px 0 0 4px;
}
</style>
