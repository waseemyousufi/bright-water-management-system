<template>
  <div
    class="submenu-item"
    :class="{
      nested: isNested,
      active: isActive
    }"
    @click="$emit('click')"
  >
    <b-icon :icon="icon" class="submenu-icon"></b-icon>
    <span class="submenu-label">{{ label }}</span>
    <div v-if="isActive" class="active-dot"></div>
  </div>
</template>

<script>
export default {
  name: 'SubMenuItem',
  props: {
    icon: String,
    label: String,
    isNested: Boolean,
    isActive: Boolean,
    to: String
  }
}
</script>

<style lang="scss" scoped>
.submenu-item {
  display: flex;
  align-items: center;
  padding: 0.5rem 0.85rem;
  margin: 0.08rem 0;
  border-radius: 12px;
  cursor: pointer;
  transition: all 0.12s ease;
  color: var(--sidebar-text-muted);
  font-size: 0.82rem;
  position: relative;

  &:hover {
    color: var(--sidebar-text);
    background: rgba(255, 255, 255, 0.08);
    padding-inline-start: 1.05rem;
  }

  &.active {
    color: #ffffff;
    background: rgba(196, 181, 253, 0.16);
    font-weight: 600;

    .submenu-icon {
      color: #ddd6fe;
    }

    .active-dot {
      position: absolute;
      inset-inline-end: 10px;
      width: 6px;
      height: 6px;
      background: #ddd6fe;
      border-radius: 50%;
      box-shadow: 0 0 10px rgba(221, 214, 254, 0.6);
    }
  }

  &.nested {
    padding-inline-start: 1.1rem;
    font-size: 0.78rem;

    &:hover {
      padding-inline-start: 1.3rem;
    }

    &.active {
      padding-inline-start: 1.1rem;
    }
  }

  .submenu-icon {
    font-size: 0.95rem;
    margin-inline-end: 0.6rem;
    opacity: 0.85;
    transition: color 0.12s ease;
  }

  .submenu-label {
    white-space: nowrap;
    flex: 1;
  }
}
</style>
