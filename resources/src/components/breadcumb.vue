<template>
    <div>
       <div class="breadcrumb">
            <slot name="header">
                    <ul>
                        <li><a href=""> {{folder}} </a></li>
                        <li> {{page}} </li>
                    </ul>
            </slot>
        </div>
        <div class="separator-breadcrumb border-top"></div>
    </div>
</template>
<script>
export default {
    props:['page','folder'],
   
}
</script>
<style scoped>
.breadcrumb {
  margin: 0;
  padding: 0;
}

.breadcrumb ul {
  margin: 0;
  padding: 0;
  list-style: none;
  display: flex;
  align-items: center;
  gap: 0.55rem;
  font-size: 0.82rem;
  line-height: 1;
  flex-wrap: wrap;
}

.breadcrumb li {
  margin: 0;
  display: inline-flex;
  align-items: center;
  min-height: 34px;
  padding: 0.55rem 0.8rem;
  border: 1px solid var(--app-border);
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.72);
  color: var(--app-text-soft);
  font-weight: 700;
  box-shadow: var(--app-shadow-xs);
}

.breadcrumb li:last-child {
  background: rgba(79, 70, 229, 0.08);
  border-color: rgba(79, 70, 229, 0.14);
  color: var(--app-primary-strong);
}

.breadcrumb li::after {
  display: none;
}

.breadcrumb a {
  color: inherit;
}

.breadcrumb a:hover {
  color: var(--app-primary);
}

.separator-breadcrumb {
  margin: 0;
  display: none;
}
</style>
