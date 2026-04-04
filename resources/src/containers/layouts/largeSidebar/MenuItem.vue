<template>
  <div
    class="menu-item"
    :class="{ active: isActive, collapsed: isCollapsed }"
    @click="$emit('click')"
  >
    <div class="menu-icon">
      <b-icon :icon="icon"></b-icon>
    </div>
    <span class="menu-label" v-show="!isCollapsed">{{ label }}</span>
    <div class="active-indicator" v-if="isActive"></div>
  </div>
</template>

<script>
export default {
  name: 'MenuItem',
  props: {
    icon: String,
    label: String,
    isActive: Boolean,
    isCollapsed: Boolean,
    to: String
  }
}
</script>

<style lang="scss" scoped>
.menu-item {
  display: flex;
  align-items: center;
  padding: 0.68rem 0.8rem;
  margin: 0.16rem 0.35rem;
  border-radius: 14px;
  cursor: pointer;
  transition: all 0.12s ease;
  position: relative;
  color: var(--sidebar-text);

  &:hover {
    color: #ffffff;
    background: var(--sidebar-surface-strong);
  }

  &.active {
    color: #ffffff;
    background: linear-gradient(
      135deg,
      rgba(255, 255, 255, 0.18) 0%,
      rgba(255, 255, 255, 0.08) 18%,
      rgba(196, 181, 253, 0.28) 100%
    ),
    var(--app-gradient);
    box-shadow: 0 16px 26px -18px rgba(79, 70, 229, 0.58);

    .menu-icon {
      color: #ffffff;
    }
  }

  &.collapsed {
    justify-content: center;
    padding: 0.68rem;

    .active-indicator {
      inset-inline-start: auto;
      inset-inline-end: 4px;
      top: 4px;
      transform: none;
      width: 8px;
      height: 8px;
      border-radius: 50%;
    }
  }

  .menu-icon {
    font-size: 1.05rem;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 22px;
    color: currentColor;
  }

  .menu-label {
    margin-inline-start: 0.6rem;
    font-size: 0.86rem;
    font-weight: 600;
    white-space: nowrap;
  }

  .active-indicator {
    position: absolute;
    inset-inline-start: 0;
    top: 50%;
    transform: translateY(-50%);
    width: 3px;
    height: 16px;
    background: rgba(255, 255, 255, 0.9);
    border-radius: 0 4px 4px 0;
  }
}

:deep([dir="rtl"]) .menu-item .active-indicator {
  border-radius: 4px 0 0 4px;
}
</style>
