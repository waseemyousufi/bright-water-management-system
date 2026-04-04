<template>
  <div class="app-sidebar">
    <!-- Mobile Toggle Button -->
    <b-button
      variant="primary"
      class="mobile-toggle d-lg-none"
      @click="toggleMobileMenu"
    >
      <b-icon icon="list"></b-icon>
    </b-button>

    <!-- Main Sidebar Container -->
    <div
      class="sidebar-container"
      :class="{
        'is-collapsed': isCollapsed,
        'is-mobile-open': isMobileOpen,
        'has-secondary': showSecondary
      }"
    >
      <!-- Brand Logo Area -->
      <div class="sidebar-brand">
        <div class="brand-icon">
          <b-icon icon="hexagon-fill" class="logo-icon"></b-icon>
        </div>
        <span class="brand-text" v-show="!isCollapsed">NEXUS</span>
        <b-button
          variant="link"
          class="collapse-btn d-none d-lg-flex"
          @click="toggleCollapse"
        >
          <b-icon :icon="collapseIcon"></b-icon>
        </b-button>
      </div>

      <!-- Search Input (fast, debounced) -->
      <div class="sidebar-search">
        <div class="search-input-wrapper">
          <input
            v-model="searchQuery"
            @input="onSearchInput"
            placeholder="Search..."
            aria-label="Search sidebar items"
            class="search-input"
          />
          <i class="search-icon i-Search"></i>
          <button v-if="searchQuery" class="clear-btn" @click="clearSearch" aria-label="Clear search">
            &times;
          </button>
        </div>
      </div>

      <!-- Primary Navigation -->
      <div class="sidebar-primary">
        <vue-perfect-scrollbar :settings="scrollSettings">
          <nav class="nav-menu">
            <!-- Dashboard (standalone) -->
            <menu-item
              icon="speedometer2"
              :label="$t('dashboard')"
              :to="'/app/dashboard'"
              :is-collapsed="isCollapsed"
              :is-active="activeMenu === 'dashboard'"
              @click="selectMenu('dashboard'); navigateTo('/app/dashboard')"
            />

            <!-- Products -->
            <menu-group
              data-group="products"
              icon="box-seam"
              :label="$t('Products')"
              :is-collapsed="isCollapsed"
              :is-active="activeGroup === 'products'"
              :has-permission="hasAnyPermission(['products_add', 'products_view', 'barcode_view', 'brand', 'unit', 'category'])"
              @toggle="toggleGroup('products')"
            >
              <sub-menu-item
                v-if="hasPermission('category')"
                icon="tags"
                :label="$t('Categories')"
                to="/app/products/Categories"
                :is-active="activeSubMenu === '/app/products/Categories'"
                @click="navigateTo('/app/products/Categories')"
              />
              <sub-menu-item
                v-if="hasPermission('brand')"
                icon="award"
                :label="$t('Brand')"
                to="/app/products/Brands"
                :is-active="activeSubMenu === '/app/products/Brands'"
                @click="navigateTo('/app/products/Brands')"
              />
              <sub-menu-item
                v-if="hasPermission('unit')"
                icon="rulers"
                :label="$t('Units')"
                to="/app/products/Units"
                :is-active="activeSubMenu === '/app/products/Units'"
                @click="navigateTo('/app/products/Units')"
              />
              <sub-menu-item
                v-if="hasPermission('products_add')"
                icon="plus-circle"
                :label="$t('AddProduct')"
                to="/app/products/store"
                :is-active="activeSubMenu === '/app/products/store'"
                @click="navigateTo('/app/products/store')"
              />
              <sub-menu-item
                v-if="hasPermission('products_view')"
                icon="list-ul"
                :label="$t('productsList')"
                to="/app/products/list"
                :is-active="activeSubMenu === '/app/products/list'"
                @click="navigateTo('/app/products/list')"
              />
              <sub-menu-item
                v-if="hasPermission('barcode_view')"
                icon="upc-scan"
                :label="$t('Printbarcode')"
                to="/app/products/barcode"
                :is-active="activeSubMenu === '/app/products/barcode'"
                @click="navigateTo('/app/products/barcode')"
              />
            </menu-group>

            <!-- Purchases -->
            <menu-group
              data-group="purchases"
              icon="cart-plus"
              :label="$t('Purchases')"
              :is-collapsed="isCollapsed"
              :is-active="activeGroup === 'purchases'"
              :has-permission="hasAnyPermission(['Purchases_view', 'Purchases_add', 'Purchase_Returns_view'])"
              @toggle="toggleGroup('purchases')"
            >
              <sub-menu-item
                v-if="hasPermission('Purchases_add')"
                icon="plus-circle"
                :label="$t('AddPurchase')"
                to="/app/purchases/store"
                :is-active="activeSubMenu === '/app/purchases/store'"
                @click="navigateTo('/app/purchases/store')"
              />
              <sub-menu-item
                v-if="hasPermission('Purchases_view')"
                icon="list-ul"
                :label="$t('ListPurchases')"
                to="/app/purchases/list"
                :is-active="activeSubMenu === '/app/purchases/list'"
                @click="navigateTo('/app/purchases/list')"
              />
              <sub-menu-item
                v-if="hasPermission('Purchase_Returns_view')"
                icon="arrow-return-left"
                :label="$t('PurchasesReturn')"
                to="/app/purchase_return/list"
                :is-active="activeSubMenu === '/app/purchase_return/list'"
                @click="navigateTo('/app/purchase_return/list')"
              />
            </menu-group>

            <!-- Sales -->
            <menu-group
              data-group="sales"
              icon="shop"
              :label="$t('Sales')"
              :is-collapsed="isCollapsed"
              :is-active="activeGroup === 'sales'"
              :has-permission="hasAnyPermission(['Sales_view', 'Sales_add', 'Pos_view', 'shipment', 'Sale_Returns_view'])"
              @toggle="toggleGroup('sales')"
            >
              <sub-menu-item
                v-if="hasPermission('Sales_add')"
                icon="plus-circle"
                :label="$t('AddSale')"
                to="/app/sales/store"
                :is-active="activeSubMenu === '/app/sales/store'"
                @click="navigateTo('/app/sales/store')"
              />
              <sub-menu-item
                v-if="hasPermission('Sales_view')"
                icon="list-ul"
                :label="$t('ListSales')"
                to="/app/sales/list"
                :is-active="activeSubMenu === '/app/sales/list'"
                @click="navigateTo('/app/sales/list')"
              />
              <sub-menu-item
                v-if="hasPermission('Pos_view')"
                icon="credit-card"
                label="POS"
                to="/app/pos"
                :is-active="activeSubMenu === '/app/pos'"
                @click="navigateTo('/app/pos')"
              />
              <sub-menu-item
                v-if="hasPermission('shipment')"
                icon="truck"
                :label="$t('Shipments')"
                to="/app/sales/shipment"
                :is-active="activeSubMenu === '/app/sales/shipment'"
                @click="navigateTo('/app/sales/shipment')"
              />
              <sub-menu-item
                v-if="hasPermission('Sale_Returns_view')"
                icon="arrow-return-right"
                :label="$t('SalesReturn')"
                to="/app/sale_return/list"
                :is-active="activeSubMenu === '/app/sale_return/list'"
                @click="navigateTo('/app/sale_return/list')"
              />
            </menu-group>

            <!-- Expenses -->
            <menu-group
              data-group="expenses"
              icon="wallet2"
              :label="$t('Expenses')"
              :is-collapsed="isCollapsed"
              :is-active="activeGroup === 'expenses'"
              :has-permission="hasAnyPermission(['expense_view', 'expense_add'])"
              @toggle="toggleGroup('expenses')"
            >
              <sub-menu-item
                v-if="hasPermission('expense_add')"
                icon="plus-circle"
                :label="$t('Create_Expense')"
                to="/app/expenses/store"
                :is-active="activeSubMenu === '/app/expenses/store'"
                @click="navigateTo('/app/expenses/store')"
              />
              <sub-menu-item
                v-if="hasPermission('expense_view')"
                icon="list-ul"
                :label="$t('ListExpenses')"
                to="/app/expenses/list"
                :is-active="activeSubMenu === '/app/expenses/list'"
                @click="navigateTo('/app/expenses/list')"
              />
              <sub-menu-item
                v-if="hasPermission('expense_view')"
                icon="folder"
                :label="$t('Expense_Category')"
                to="/app/expenses/category"
                :is-active="activeSubMenu === '/app/expenses/category'"
                @click="navigateTo('/app/expenses/category')"
              />
              <sub-menu-item
                v-if="hasPermission('expense_view')"
                icon="cash-coin"
                :label="$t('Owner_pickup')"
                to="/app/expenses/ownerPickup"
                :is-active="activeSubMenu === '/app/expenses/ownerPickup'"
                @click="navigateTo('/app/expenses/ownerPickup')"
              />
              <sub-menu-item
                v-if="hasPermission('expense_view')"
                icon="bank"
                :label="$t('Loan')"
                to="/app/expenses/loan"
                :is-active="activeSubMenu === '/app/expenses/loan'"
                @click="navigateTo('/app/expenses/loan')"
              />
            </menu-group>

            <!-- Stock Adjustments -->
            <menu-group
              data-group="adjustments"
              icon="sliders"
              :label="$t('StockAdjustement')"
              :is-collapsed="isCollapsed"
              :is-active="activeGroup === 'adjustments'"
              :has-permission="hasAnyPermission(['adjustment_view', 'adjustment_add'])"
              @toggle="toggleGroup('adjustments')"
            >
              <sub-menu-item
                v-if="hasPermission('adjustment_add')"
                icon="plus-circle"
                :label="$t('CreateAdjustment')"
                to="/app/adjustments/store"
                :is-active="activeSubMenu === '/app/adjustments/store'"
                @click="navigateTo('/app/adjustments/store')"
              />
              <sub-menu-item
                v-if="hasPermission('adjustment_view')"
                icon="list-ul"
                :label="$t('ListAdjustments')"
                to="/app/adjustments/list"
                :is-active="activeSubMenu === '/app/adjustments/list'"
                @click="navigateTo('/app/adjustments/list')"
              />
            </menu-group>

            <!-- Stock Transfers -->
            <menu-group
              data-group="transfers"
              icon="arrow-left-right"
              :label="$t('StockTransfers')"
              :is-collapsed="isCollapsed"
              :is-active="activeGroup === 'transfers'"
              :has-permission="hasAnyPermission(['transfer_view', 'transfer_add'])"
              @toggle="toggleGroup('transfers')"
            >
              <sub-menu-item
                v-if="hasPermission('transfer_add')"
                icon="plus-circle"
                :label="$t('CreateTransfer')"
                to="/app/transfers/store"
                :is-active="activeSubMenu === '/app/transfers/store'"
                @click="navigateTo('/app/transfers/store')"
              />
              <sub-menu-item
                v-if="hasPermission('transfer_view')"
                icon="list-ul"
                :label="$t('ListTransfers')"
                to="/app/transfers/list"
                :is-active="activeSubMenu === '/app/transfers/list'"
                @click="navigateTo('/app/transfers/list')"
              />
            </menu-group>

            <!-- HRM -->
            <menu-group
              data-group="hrm"
              icon="people-fill"
              :label="$t('hrm')"
              :is-collapsed="isCollapsed"
              :is-active="activeGroup === 'hrm'"
              :has-permission="hasAnyPermission(['company', 'department', 'designation', 'office_shift', 'view_employee', 'attendance', 'leave', 'holiday'])"
              @toggle="toggleGroup('hrm')"
            >
              <sub-menu-item
                v-if="hasPermission('company')"
                icon="building"
                :label="$t('Company')"
                to="/app/hrm/company"
                :is-active="activeSubMenu === '/app/hrm/company'"
                @click="navigateTo('/app/hrm/company')"
              />
              <sub-menu-item
                v-if="hasPermission('department')"
                icon="diagram3"
                :label="$t('Departments')"
                to="/app/hrm/departments"
                :is-active="activeSubMenu === '/app/hrm/departments'"
                @click="navigateTo('/app/hrm/departments')"
              />
              <sub-menu-item
                v-if="hasPermission('designation')"
                icon="person-badge"
                :label="$t('Designations')"
                to="/app/hrm/designations"
                :is-active="activeSubMenu === '/app/hrm/designations'"
                @click="navigateTo('/app/hrm/designations')"
              />
              <sub-menu-item
                v-if="hasPermission('office_shift')"
                icon="clock-history"
                :label="$t('Office_Shift')"
                to="/app/hrm/office_shift"
                :is-active="activeSubMenu === '/app/hrm/office_shift'"
                @click="navigateTo('/app/hrm/office_shift')"
              />
              <sub-menu-item
                v-if="hasPermission('view_employee')"
                icon="person-lines-fill"
                :label="$t('Employees')"
                to="/app/hrm/employees"
                :is-active="activeSubMenu === '/app/hrm/employees'"
                @click="navigateTo('/app/hrm/employees')"
              />
              <sub-menu-item
                v-if="hasPermission('attendance')"
                icon="calendar-check"
                :label="$t('Attendance')"
                to="/app/hrm/attendance"
                :is-active="activeSubMenu === '/app/hrm/attendance'"
                @click="navigateTo('/app/hrm/attendance')"
              />

              <!-- Nested Leave Group -->
              <div class="nested-group" v-if="hasPermission('leave')">
                <div
                  class="nested-header"
                  @click="toggleNested('hrm-leave')"
                  :class="{ active: activeNested === 'hrm-leave' || isNestedActive(['/app/hrm/leaves/list', '/app/hrm/leaves/type']) }"
                >
                  <b-icon icon="calendar-week"></b-icon>
                  <span>{{ $t('Leave_request') }}</span>
                  <b-icon
                    :icon="activeNested === 'hrm-leave' ? 'chevron-up' : 'chevron-down'"
                    class="nested-arrow"
                  ></b-icon>
                </div>
                <b-collapse v-model="nestedOpen['hrm-leave']">
                  <sub-menu-item
                    icon="card-list"
                    :label="$t('Leave_request')"
                    is-nested
                    to="/app/hrm/leaves/list"
                    :is-active="activeSubMenu === '/app/hrm/leaves/list'"
                    @click="navigateTo('/app/hrm/leaves/list')"
                  />
                  <sub-menu-item
                    icon="bookmark-star"
                    :label="$t('Leave_type')"
                    is-nested
                    to="/app/hrm/leaves/type"
                    :is-active="activeSubMenu === '/app/hrm/leaves/type'"
                    @click="navigateTo('/app/hrm/leaves/type')"
                  />
                </b-collapse>
              </div>

              <sub-menu-item
                v-if="hasPermission('holiday')"
                icon="calendar-event"
                :label="$t('Holidays')"
                to="/app/hrm/holidays"
                :is-active="activeSubMenu === '/app/hrm/holidays'"
                @click="navigateTo('/app/hrm/holidays')"
              />
            </menu-group>

            <!-- People -->
            <menu-group
              data-group="people"
              icon="people-fill"
              :label="$t('People')"
              :is-collapsed="isCollapsed"
              :is-active="activeGroup === 'people'"
              :has-permission="hasAnyPermission(['Customers_view', 'Suppliers_view', 'users_view'])"
              @toggle="toggleGroup('people')"
            >
              <sub-menu-item
                v-if="hasPermission('Customers_view')"
                icon="person"
                :label="$t('Customers')"
                to="/app/People/Customers"
                :is-active="activeSubMenu === '/app/People/Customers'"
                @click="navigateTo('/app/People/Customers')"
              />
              <sub-menu-item
                v-if="hasPermission('Suppliers_view')"
                icon="truck-flatbed"
                :label="$t('Suppliers')"
                to="/app/People/Suppliers"
                :is-active="activeSubMenu === '/app/People/Suppliers'"
                @click="navigateTo('/app/People/Suppliers')"
              />
              <sub-menu-item
                v-if="hasPermission('users_view')"
                icon="person-circle"
                :label="$t('Users')"
                to="/app/People/Users"
                :is-active="activeSubMenu === '/app/People/Users'"
                @click="navigateTo('/app/People/Users')"
              />
              <sub-menu-item
                v-if="hasPermission('users_view')"
                icon="lock"
                :label="$t('Owner')"
                to="/app/People/owner"
                :is-active="activeSubMenu === '/app/People/owner'"
                @click="navigateTo('/app/People/owner')"
              />
              <sub-menu-item
                v-if="hasPermission('users_view')"
                icon="cash-stack"
                :label="$t('LoanPeople')"
                to="/app/People/loanPeople"
                :is-active="activeSubMenu === '/app/People/loanPeople'"
                @click="navigateTo('/app/People/loanPeople')"
              />
            </menu-group>

            <!-- Reports -->
            <menu-group
              data-group="reports"
              icon="bar-chart-line"
              :label="$t('Reports')"
              :is-collapsed="isCollapsed"
              :is-active="activeGroup === 'reports'"
              :has-permission="hasAnyPermission([
                'Reports_payments_Sales', 'Reports_payments_Purchases', 'Reports_payments_Sale_Returns',
                'Reports_payments_purchase_Return', 'Warehouse_report', 'Reports_profit', 'Reports_purchase',
                'Reports_quantity_alerts', 'Reports_sales', 'product_sales_report', 'product_purchases_report',
                'Reports_suppliers', 'Reports_customers', 'Top_products', 'Top_customers', 'users_report',
                'product_report', 'stock_report', 'receivable_amount', 'goods_expiry_date', 'payable_amount'
              ])"
              @toggle="toggleGroup('reports')"
            >
              <!-- Payments Nested -->
              <div
                class="nested-group"
                v-if="hasAnyPermission(['Reports_payments_Purchases', 'Reports_payments_Sales', 'Reports_payments_Sale_Returns', 'Reports_payments_purchase_Return'])"
              >
                <div
                  class="nested-header"
                  @click="toggleNested('reports-payments')"
                  :class="{ active: activeNested === 'reports-payments' || isNestedActive([
                    '/app/reports/payments_purchase', '/app/reports/payments_sale',
                    '/app/reports/payments_sales_returns', '/app/reports/payments_purchases_returns'
                  ])}"
                >
                  <b-icon icon="credit-card-fill"></b-icon>
                  <span>{{ $t('Payments') }}</span>
                  <b-icon
                    :icon="activeNested === 'reports-payments' ? 'chevron-up' : 'chevron-down'"
                    class="nested-arrow"
                  ></b-icon>
                </div>
                <b-collapse v-model="nestedOpen['reports-payments']">
                  <sub-menu-item
                    v-if="hasPermission('Reports_payments_Purchases')"
                    icon="bag-check"
                    :label="$t('Purchases')"
                    is-nested
                    to="/app/reports/payments_purchase"
                    :is-active="activeSubMenu === '/app/reports/payments_purchase'"
                    @click="navigateTo('/app/reports/payments_purchase')"
                  />
                  <sub-menu-item
                    v-if="hasPermission('Reports_payments_Sales')"
                    icon="shop-window"
                    :label="$t('Sales')"
                    is-nested
                    to="/app/reports/payments_sale"
                    :is-active="activeSubMenu === '/app/reports/payments_sale'"
                    @click="navigateTo('/app/reports/payments_sale')"
                  />
                  <sub-menu-item
                    v-if="hasPermission('Reports_payments_Sale_Returns')"
                    icon="arrow-return-right"
                    :label="$t('SalesReturn')"
                    is-nested
                    to="/app/reports/payments_sales_returns"
                    :is-active="activeSubMenu === '/app/reports/payments_sales_returns'"
                    @click="navigateTo('/app/reports/payments_sales_returns')"
                  />
                  <sub-menu-item
                    v-if="hasPermission('Reports_payments_purchase_Return')"
                    icon="arrow-return-left"
                    :label="$t('PurchasesReturn')"
                    is-nested
                    to="/app/reports/payments_purchases_returns"
                    :is-active="activeSubMenu === '/app/reports/payments_purchases_returns'"
                    @click="navigateTo('/app/reports/payments_purchases_returns')"
                  />
                </b-collapse>
              </div>

              <sub-menu-item
                v-if="hasPermission('Reports_profit')"
                icon="pie-chart-fill"
                :label="$t('ProfitandLoss')"
                to="/app/reports/profit_and_loss"
                :is-active="activeSubMenu === '/app/reports/profit_and_loss'"
                @click="navigateTo('/app/reports/profit_and_loss')"
              />
              <sub-menu-item
                v-if="hasPermission('Reports_profit')"
                icon="wallet"
                :label="$t('ExpenseReport')"
                to="/app/reports/expense_report"
                :is-active="activeSubMenu === '/app/reports/expense_report'"
                @click="navigateTo('/app/reports/expense_report')"
              />
              <sub-menu-item
                v-if="hasPermission('Reports_profit')"
                icon="arrow-left-right"
                :label="$t('MoneyTransferReport')"
                to="/app/reports/money_transfer_report"
                :is-active="activeSubMenu === '/app/reports/money_transfer_report'"
                @click="navigateTo('/app/reports/money_transfer_report')"
              />
              <sub-menu-item
                v-if="hasPermission('Reports_quantity_alerts')"
                icon="exclamation-triangle"
                :label="$t('ProductQuantityAlerts')"
                to="/app/reports/quantity_alerts"
                :is-active="activeSubMenu === '/app/reports/quantity_alerts'"
                @click="navigateTo('/app/reports/quantity_alerts')"
              />
              <sub-menu-item
                v-if="hasPermission('Warehouse_report')"
                icon="house-door"
                :label="$t('Warehouse_report')"
                to="/app/reports/warehouse_report"
                :is-active="activeSubMenu === '/app/reports/warehouse_report'"
                @click="navigateTo('/app/reports/warehouse_report')"
              />
              <sub-menu-item
                v-if="hasPermission('stock_report')"
                icon="box"
                :label="$t('stock_report')"
                to="/app/reports/stock_report"
                :is-active="activeSubMenu === '/app/reports/stock_report'"
                @click="navigateTo('/app/reports/stock_report')"
              />
              <sub-menu-item
                v-if="hasPermission('product_report')"
                icon="box"
                :label="$t('product_report')"
                to="/app/reports/product_report"
                :is-active="activeSubMenu === '/app/reports/product_report'"
                @click="navigateTo('/app/reports/product_report')"
              />
              <sub-menu-item
                v-if="hasPermission('Reports_sales')"
                icon="graph-up"
                :label="$t('SalesReport')"
                to="/app/reports/sales_report"
                :is-active="activeSubMenu === '/app/reports/sales_report'"
                @click="navigateTo('/app/reports/sales_report')"
              />
              <sub-menu-item
                v-if="hasPermission('product_sales_report')"
                icon="cart-check"
                :label="$t('product_sales_report')"
                to="/app/reports/product_sales_report"
                :is-active="activeSubMenu === '/app/reports/product_sales_report'"
                @click="navigateTo('/app/reports/product_sales_report')"
              />
              <sub-menu-item
                v-if="hasPermission('Reports_purchase')"
                icon="bag-plus"
                :label="$t('PurchasesReport')"
                to="/app/reports/purchase_report"
                :is-active="activeSubMenu === '/app/reports/purchase_report'"
                @click="navigateTo('/app/reports/purchase_report')"
              />
              <sub-menu-item
                v-if="hasPermission('product_purchases_report')"
                icon="bag-dash"
                :label="$t('Product_purchases_report')"
                to="/app/reports/product_purchases_report"
                :is-active="activeSubMenu === '/app/reports/product_purchases_report'"
                @click="navigateTo('/app/reports/product_purchases_report')"
              />
              <sub-menu-item
                v-if="hasPermission('Reports_customers')"
                icon="people"
                :label="$t('CustomersReport')"
                to="/app/reports/customers_report"
                :is-active="activeSubMenu === '/app/reports/customers_report'"
                @click="navigateTo('/app/reports/customers_report')"
              />
              <sub-menu-item
                v-if="hasPermission('Reports_suppliers')"
                icon="file-person"
                :label="$t('SuppliersReport')"
                to="/app/reports/providers_report"
                :is-active="activeSubMenu === '/app/reports/providers_report'"
                @click="navigateTo('/app/reports/providers_report')"
              />
              <sub-menu-item
                v-if="hasPermission('Top_products')"
                icon="trophy"
                :label="$t('Top_Selling_Products')"
                to="/app/reports/top_selling_products"
                :is-active="activeSubMenu === '/app/reports/top_selling_products'"
                @click="navigateTo('/app/reports/top_selling_products')"
              />
              <sub-menu-item
                v-if="hasPermission('Top_customers')"
                icon="stars"
                :label="$t('Top_customers')"
                to="/app/reports/top_customers"
                :is-active="activeSubMenu === '/app/reports/top_customers'"
                @click="navigateTo('/app/reports/top_customers')"
              />
              <sub-menu-item
                v-if="hasPermission('users_report')"
                icon="person-check"
                :label="$t('Users_Report')"
                to="/app/reports/users_report"
                :is-active="activeSubMenu === '/app/reports/users_report'"
                @click="navigateTo('/app/reports/users_report')"
              />
              <sub-menu-item
                v-if="hasPermission('receivable_amount')"
                icon="cash"
                :label="$t('RecievableAmount')"
                to="/app/reports/receivableAmount_report"
                :is-active="activeSubMenu === '/app/reports/receivableAmount_report'"
                @click="navigateTo('/app/reports/receivableAmount_report')"
              />
              <sub-menu-item
                v-if="hasPermission('payable_amount')"
                icon="credit-card"
                :label="$t('PayableAmount')"
                to="/app/reports/payableAmount_report"
                :is-active="activeSubMenu === '/app/reports/payableAmount_report'"
                @click="navigateTo('/app/reports/payableAmount_report')"
              />
              <sub-menu-item
                v-if="hasPermission('goods_expiry_date')"
                icon="calendar-x"
                :label="$t('GoodsExpiryDate')"
                to="/app/reports/goods_expiry_date"
                :is-active="activeSubMenu === '/app/reports/goods_expiry_date'"
                @click="navigateTo('/app/reports/goods_expiry_date')"
              />
              <sub-menu-item
                v-if="hasPermission('goods_expiry_date')"
                icon="bag-x"
                :label="$t('PurchaseWithExpiryDate')"
                to="/app/reports/purchase_expiry_goods"
                :is-active="activeSubMenu === '/app/reports/purchase_expiry_goods'"
                @click="navigateTo('/app/reports/purchase_expiry_goods')"
              />
            </menu-group>

            <!-- Settings -->
            <menu-group
              data-group="settings"
              icon="gear-fill"
              :label="$t('Settings')"
              :is-collapsed="isCollapsed"
              :is-active="activeGroup === 'settings'"
              :has-permission="hasAnyPermission([
                'setting_system', 'sms_settings', 'pos_settings', 'payment_gateway', 'mail_settings',
                'warehouse', 'MoneyAccount', 'backup', 'currency', 'permissions_view'
              ])"
              @toggle="toggleGroup('settings')"
            >
              <sub-menu-item
                icon="person-circle"
                :label="$t('profil')"
                to="/app/profile"
                :is-active="activeSubMenu === '/app/profile'"
                @click="navigateTo('/app/profile')"
              />
              <sub-menu-item
                v-if="hasPermission('setting_system')"
                icon="sliders"
                :label="$t('SystemSettings')"
                to="/app/settings/System_settings"
                :is-active="activeSubMenu === '/app/settings/System_settings'"
                @click="navigateTo('/app/settings/System_settings')"
              />
              <sub-menu-item
                v-if="hasPermission('pos_settings')"
                icon="cash"
                :label="$t('pos_settings')"
                to="/app/settings/pos_settings"
                :is-active="activeSubMenu === '/app/settings/pos_settings'"
                @click="navigateTo('/app/settings/pos_settings')"
              />
              <sub-menu-item
                v-if="hasPermission('permissions_view')"
                icon="key-fill"
                :label="$t('GroupPermissions')"
                to="/app/settings/permissions"
                :is-active="activeSubMenu === '/app/settings/permissions'"
                @click="navigateTo('/app/settings/permissions')"
              />
              <sub-menu-item
                v-if="hasPermission('warehouse')"
                icon="building"
                :label="$t('Warehouses')"
                to="/app/settings/Warehouses"
                :is-active="activeSubMenu === '/app/settings/Warehouses'"
                @click="navigateTo('/app/settings/Warehouses')"
              />
              <sub-menu-item
                v-if="hasPermission('currency')"
                icon="currency-dollar"
                :label="$t('Currencies')"
                to="/app/settings/Currencies"
                :is-active="activeSubMenu === '/app/settings/Currencies'"
                @click="navigateTo('/app/settings/Currencies')"
              />
              <sub-menu-item
                v-if="hasPermission('currency')"
                icon="bank2"
                :label="$t('MoneyAccount')"
                to="/app/settings/moneyAccount"
                :is-active="activeSubMenu === '/app/settings/moneyAccount'"
                @click="navigateTo('/app/settings/moneyAccount')"
              />
              <sub-menu-item
                v-if="hasPermission('backup')"
                icon="cloud-arrow-up"
                :label="$t('Backup')"
                to="/app/settings/Backup"
                :is-active="activeSubMenu === '/app/settings/Backup'"
                @click="navigateTo('/app/settings/Backup')"
              />
              <sub-menu-item
                icon="receipt"
                :label="$t('systemBill')"
                to="/app/settings/SystemBill"
                :is-active="activeSubMenu === '/app/settings/SystemBill'"
                @click="navigateTo('/app/settings/SystemBill')"
              />
            </menu-group>
          </nav>
        </vue-perfect-scrollbar>
      </div>

      <!-- User Profile Footer -->
      <div class="sidebar-footer" v-if="!isCollapsed">
        <div class="user-profile" :dir="isRtl ? 'rtl' : 'ltr'">
          <b-avatar
            :text="userInitials"
            variant="primary"
            class="user-avatar"
          ></b-avatar>
          <div class="user-info">
            <span class="user-name">{{ currentUser?.name || 'Admin User' }}</span>
            <span class="user-role">{{ currentUser?.role || 'Administrator' }}</span>
          </div>
          <b-dropdown
            variant="link"
            no-caret
            :right="!isRtl"
            class="user-menu"
            menu-class="user-menu-dropdown"
            toggle-class="text-decoration-none"
          >
            <template #button-content>
              <b-icon icon="three-dots-vertical"></b-icon>
            </template>
            <b-dropdown-item @click="navigateTo('/app/profile')">
              <b-icon icon="person" class="user-menu-icon"></b-icon> Profile
            </b-dropdown-item>
            <b-dropdown-item @click="logout">
              <b-icon icon="box-arrow-right" class="user-menu-icon"></b-icon> Logout
            </b-dropdown-item>
          </b-dropdown>
        </div>
      </div>
    </div>

    <!-- Overlay for mobile -->
    <div
      class="sidebar-overlay"
      :class="{ active: isMobileOpen }"
      @click="closeMobileMenu"
    ></div>
  </div>
</template>

<script>
import MenuItem from './MenuItem.vue'
import MenuGroup from './MenuGroup.vue'
import SubMenuItem from './SubMenuItem.vue'
import { isMobile } from "mobile-device-detect";
import { mapGetters, mapActions } from "vuex";
import { getDocumentDirection } from "../../../utils/language-direction";

export default {
  name: 'AppSidebar',

  components: {
    MenuItem,
    MenuGroup,
    SubMenuItem
  },

  props: {
    isCollapsed: {
      type: Boolean,
      default: false
    },
    isMobileOpen: {
      type: Boolean,
      default: false
    }
  },

  data() {
    return {
      activeMenu: 'dashboard',
      activeGroup: null,
      savedActiveGroup: null, // remembers user's/group state to restore after search
      activeSubMenu: '',
      activeNested: null,
      nestedOpen: {},
      isMobile,
      scrollSettings: {
        suppressScrollX: true,
        wheelPropagation: false
      },
      // Route to menu mapping
      routeMapping: {
        '/app/dashboard': { menu: 'dashboard', group: null },
        '/app/products': { menu: 'products', group: 'products' },
        '/app/purchases': { menu: 'purchases', group: 'purchases' },
        '/app/purchase_return': { menu: 'purchases', group: 'purchases' },
        '/app/sales': { menu: 'sales', group: 'sales' },
        '/app/sale_return': { menu: 'sales', group: 'sales' },
        '/app/pos': { menu: 'sales', group: 'sales' },
        '/app/expenses': { menu: 'expenses', group: 'expenses' },
        '/app/adjustments': { menu: 'adjustments', group: 'adjustments' },
        '/app/transfers': { menu: 'transfers', group: 'transfers' },
        '/app/hrm': { menu: 'hrm', group: 'hrm' },
        '/app/People': { menu: 'people', group: 'people' },
        '/app/reports': { menu: 'reports', group: 'reports' },
        '/app/settings': { menu: 'settings', group: 'settings' },
        '/app/profile': { menu: 'settings', group: 'settings' }
      },

      // Search
      searchQuery: '',
      searchDebounce: null
    };
  },

  computed: {
    ...mapGetters(["currentUserPermissions", "currentUser"]),

    isRtl() {
      const currentLocale = this.$i18n ? this.$i18n.locale : "en";
      return getDocumentDirection(currentLocale) === "rtl";
    },

    collapseIcon() {
      if (this.isCollapsed) {
        return this.isRtl ? "chevron-left" : "chevron-right";
      }
      return this.isRtl ? "chevron-right" : "chevron-left";
    },

    showSecondary() {
      return this.activeGroup !== null && !this.isCollapsed;
    },

    userInitials() {
      const name = this.currentUser?.name || 'Admin User';
      return name.split(' ').map(n => n[0]).join('').toUpperCase().slice(0, 2);
    }
  },

  watch: {
    isCollapsed(newValue) {
      if (newValue) {
        this.activeGroup = null;
      } else {
        // restore savedActiveGroup when expanded (if any)
        this.activeGroup = this.savedActiveGroup || null;
      }
      // re-apply search when collapsed/expanded
      this.$nextTick(() => {
        this.filterSidebar();
      });
    },
    '$route.path': {
      immediate: true,
      handler(newPath) {
        this.updateActiveMenuFromRoute(newPath);
      }
    }
  },

  mounted() {
    // Set initial active state from current route
    this.updateActiveMenuFromRoute(this.$route.path);
    window.addEventListener("resize", this.handleResize);
    // initial filter (in case there's an existing search value)
    this.filterSidebar();
  },

  beforeDestroy() {
    window.removeEventListener("resize", this.handleResize);
    if (this.searchDebounce) clearTimeout(this.searchDebounce);
  },

  methods: {
    ...mapActions(["changeSidebarProperties", "logout"]),

    setCollapsed(value) {
      this.$emit('update:isCollapsed', value);
      this.$emit('collapse-changed', value);
    },

    setMobileOpen(value) {
      this.$emit('update:isMobileOpen', value);
    },

    hasPermission(permission) {
      return this.currentUserPermissions?.includes(permission);
    },

    hasAnyPermission(permissions) {
      return permissions.some(p => this.currentUserPermissions?.includes(p));
    },

    // Check if any route in array is active
    isNestedActive(routes) {
      return routes.some(route => this.activeSubMenu === route);
    },

    // Update active menu based on current route
    updateActiveMenuFromRoute(path) {
      this.activeSubMenu = path;

      // Find matching route in mapping
      let matched = false;

      // Check exact matches first
      if (this.routeMapping[path]) {
        const mapping = this.routeMapping[path];
        this.activeMenu = mapping.menu;
        this.activeGroup = mapping.group;
        matched = true;
      } else {
        // Check partial matches (for nested routes)
        for (const [route, mapping] of Object.entries(this.routeMapping)) {
          if (path.startsWith(route)) {
            this.activeMenu = mapping.menu;
            this.activeGroup = mapping.group;
            matched = true;
            break;
          }
        }
      }

      // Default to dashboard if no match
      if (!matched) {
        this.activeMenu = 'dashboard';
        this.activeGroup = null;
      }

      // Save the active group state so we can restore it after searches
      this.savedActiveGroup = this.activeGroup;

      // Auto-expand nested groups if needed
      this.autoExpandNestedGroups(path);

      // ensure search filter doesn't hide the active item and don't force-open groups (filterSidebar will temporarily open if needed)
      this.$nextTick(() => this.filterSidebar());
    },

    // Auto expand nested groups based on route
    autoExpandNestedGroups(path) {
      // HRM Leave routes
      if (path.includes('/app/hrm/leaves')) {
        this.$set(this.nestedOpen, 'hrm-leave', true);
        this.activeNested = 'hrm-leave';
      }
      // Reports Payments routes
      else if (path.includes('/app/reports/payments')) {
        this.$set(this.nestedOpen, 'reports-payments', true);
        this.activeNested = 'reports-payments';
      }
    },

    toggleCollapse() {
      const nextValue = !this.isCollapsed;
      this.setCollapsed(nextValue);
      if (nextValue) {
        this.activeGroup = null;
        this.savedActiveGroup = null;
      }
    },

    toggleMobileMenu() {
      this.setMobileOpen(!this.isMobileOpen);
    },

    closeMobileMenu() {
      this.setMobileOpen(false);
    },

    selectMenu(menu) {
      this.activeMenu = menu;
      this.activeGroup = null;
      if (this.isMobile) {
        this.closeMobileMenu();
      }
    },

    toggleGroup(group) {
      if (this.activeGroup === group) {
        this.activeGroup = null;
      } else {
        this.activeGroup = group;
      }
      // Save user's explicit choice (so it is restored after search)
      this.savedActiveGroup = this.activeGroup;
    },

    toggleNested(nested) {
      if (this.activeNested === nested) {
        this.activeNested = null;
        this.$set(this.nestedOpen, nested, false);
      } else {
        this.activeNested = nested;
        this.$set(this.nestedOpen, nested, true);
      }
    },

    navigateTo(path) {
      this.$router.push(path);
      if (this.isMobile) {
        this.closeMobileMenu();
      }
    },

    handleResize() {
      if (window.innerWidth > 992 && this.isMobileOpen) {
        this.setMobileOpen(false);
      }
    },

    // --- Search logic (only open first matched group temporarily; preserves savedActiveGroup)
    onSearchInput() {
      if (this.searchDebounce) clearTimeout(this.searchDebounce);
      this.searchDebounce = setTimeout(() => {
        this.filterSidebar();
      }, 120);
    },

    clearSearch() {
      this.searchQuery = '';
      this.filterSidebar();
      this.$nextTick(() => {
        const input = this.$el.querySelector('.search-input');
        if (input) input.focus();
      });
    },

    filterSidebar() {
      const q = (this.searchQuery || '').trim().toLowerCase();
      const nav = this.$el.querySelector('.nav-menu');
      if (!nav) return;

      const addHidden = el => el && el.classList.add('search-hidden');
      const removeHidden = el => el && el.classList.remove('search-hidden');

      // Reset when query is empty: remove all hiding and restore saved active group
      if (!q) {
        nav.querySelectorAll('.search-hidden').forEach(el => el.classList.remove('search-hidden'));
        // restore activeGroup to savedActiveGroup (user / route state)
        this.activeGroup = this.savedActiveGroup || null;
        return;
      }

      // For a non-empty query: hide everything by default then selectively reveal matches
      // 1) Top-level standalone menu items (non-group)
      const topMenuItems = Array.from(nav.querySelectorAll(':scope > .menu-item'));
      topMenuItems.forEach(item => {
        const text = (item.textContent || '').replace(/\s+/g, ' ').trim().toLowerCase();
        if (text.includes(q) || item.classList.contains('active')) {
          removeHidden(item);
        } else {
          addHidden(item);
        }
      });

      // 2) Groups: determine which groups match (header or any descendants)
      const groups = Array.from(nav.querySelectorAll(':scope > .menu-group'));
      const matchedGroupNames = [];

      groups.forEach(group => {
        const header = group.querySelector('.group-header');
        const headerText = (header && header.textContent || '').replace(/\s+/g, ' ').trim().toLowerCase();

        // Find searchable descendants inside the group
        const descendantNodes = Array.from(group.querySelectorAll('.submenu-item, .nested-header, .submenu-label, .group-label, .nested-header span'));
        const matchedDescendants = descendantNodes.filter(d => {
          const t = (d.textContent || '').replace(/\s+/g, ' ').trim().toLowerCase();
          return t.includes(q);
        });

        const groupName = group.dataset.group || null;

        if (headerText.includes(q)) {
          // header matches: reveal entire group (header + all children visible)
          removeHidden(group);
          group.querySelectorAll('.group-header, .submenu-item, .nested-header').forEach(removeHidden);
          if (groupName) matchedGroupNames.push(groupName);
        } else if (matchedDescendants.length > 0) {
          // some children match: reveal group and only matched children
          removeHidden(group);
          // hide all children first
          group.querySelectorAll('.submenu-item, .nested-header').forEach(addHidden);
          // reveal matched descendants
          matchedDescendants.forEach(d => removeHidden(d));
          if (groupName) matchedGroupNames.push(groupName);
        } else {
          // no match: hide whole group
          addHidden(group);
        }
      });

      // 3) Open only the first matched group (so UI stays consistent with single-expanded-group behavior)
      if (matchedGroupNames.length > 0) {
        // temporarily set activeGroup to first matched group (preserve savedActiveGroup)
        this.activeGroup = matchedGroupNames[0];
      } else {
        // no group matched, collapse activeGroup while searching
        this.activeGroup = null;
      }

      // 4) Ensure active items remain visible (and their parents)
      const activeNodes = Array.from(nav.querySelectorAll('.active'));
      activeNodes.forEach(a => {
        let el = a;
        while (el && el !== nav) {
          removeHidden(el);
          el = el.parentElement;
        }
      });
    }
  }
};
</script>

<style lang="scss" scoped>
.app-sidebar {
  position: relative;
  z-index: 1040;
  font-family: inherit;
  --sidebar-shadow: 0 28px 56px -28px rgba(15, 23, 42, 0.6);
}

/* small util class used by the search logic */
.search-hidden {
  display: none !important;
}

/* Mobile Toggle Button - slightly smaller for compact look */
.mobile-toggle {
  position: fixed;
  top: 0.9rem;
  inset-inline-start: 1rem;
  left: 1rem;
  right: auto;
  z-index: 1050;
  width: 44px;
  height: 44px;
  border-radius: 16px;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 18px 32px -22px rgba(79, 70, 229, 0.55);
  background: var(--app-gradient);
  border: none;
}

/* Main Container - slimmer */
.sidebar-container {
  position: fixed;
  top: 0;
  inset-inline-start: 0;
  left: 0;
  right: auto;
  height: 100vh;
  width: 220px; /* reduced width */
  background: var(--sidebar-bg);
  display: flex;
  flex-direction: column;
  transition: all 0.22s cubic-bezier(0.4, 0, 0.2, 1);
  z-index: 1040;
  box-shadow: var(--sidebar-shadow);
  border-inline-end: 1px solid var(--sidebar-border);

  &.is-collapsed {
    width: 64px; /* reduced collapsed width */

    .sidebar-brand {
      padding: 0.9rem 0.5rem;

      .brand-text {
        opacity: 0;
        width: 0;
      }
    }

    .sidebar-search { display: none; } /* hide search in collapsed state for space */
  }

  &.is-mobile-open {
    transform: translateX(0);
  }

  @media (max-width: 991.98px) {
    &:not(.is-mobile-open) {
      transform: translateX(-100%);
    }
    width: 280px;

    &.is-collapsed {
      width: 280px;
    }
  }
}

:deep([dir="rtl"]) .sidebar-container {
  left: auto;
  right: 0;
  box-shadow: -24px 0 52px -30px rgba(15, 23, 42, 0.6);

  @media (max-width: 991.98px) {
    &:not(.is-mobile-open) {
      transform: translateX(100%);
    }
  }
}

:deep([dir="rtl"]) .mobile-toggle {
  left: auto;
  right: 1rem;
}

/* Brand Section */
.sidebar-brand {
  display: flex;
  align-items: center;
  padding: 1rem 0.95rem;
  border-bottom: 1px solid var(--sidebar-border);
  position: relative;

  .brand-icon {
    width: 40px;
    height: 40px;
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.24) 0%, rgba(255, 255, 255, 0.08) 100%),
      var(--app-gradient);
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    box-shadow: 0 18px 24px -20px rgba(79, 70, 229, 0.7);

    .logo-icon {
      color: white;
      font-size: 1.15rem;
    }
  }

  .brand-text {
    margin-inline-start: 0.6rem;
    font-size: 1.05rem;
    font-weight: 800;
    letter-spacing: 0.08em;
    transition: opacity 0.16s ease;
    background: linear-gradient(135deg, #ffffff 0%, #ddd6fe 100%);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
  }

  .collapse-btn {
    position: absolute;
    inset-inline-end: 0.4rem;
    color: var(--sidebar-text-muted) !important;
    padding: 0.3rem;
    border-radius: 12px;
    background: var(--sidebar-surface);
    transition: transform 0.14s ease;

    &:hover {
      color: var(--sidebar-text) !important;
      background: var(--sidebar-surface-strong);
      transform: scale(1.05);
    }
  }
}

/* Search */
.sidebar-search {
  padding: 0.75rem 0.8rem 0.85rem;
  border-bottom: 1px solid rgba(255, 255, 255, 0.07);
  background: transparent;

  .search-input-wrapper {
    position: relative;
    display: flex;
    align-items: center;
  }

  .search-input {
    width: 100%;
    padding-top: 0.65rem;
    padding-bottom: 0.65rem;
    padding-inline-start: 0.9rem;
    padding-inline-end: 2.6rem;
    border-radius: 14px;
    border: 1px solid var(--sidebar-border);
    outline: none;
    background: var(--sidebar-surface);
    color: var(--sidebar-text);
    font-size: 0.85rem;
    transition: background 0.12s ease, box-shadow 0.12s ease, border-color 0.12s ease;
  }

  .search-input:focus {
    background: rgba(255, 255, 255, 0.12);
    border-color: rgba(196, 181, 253, 0.4);
    box-shadow: 0 0 0 0.16rem rgba(196, 181, 253, 0.16);
  }

  .search-input::placeholder {
    color: var(--sidebar-text-muted);
  }

  .search-icon {
    position: absolute;
    inset-inline-end: 0.55rem;
    right: 0.55rem;
    left: auto;
    font-size: 1rem;
    color: var(--sidebar-accent);
    opacity: 0.9;
  }

  .clear-btn {
    position: absolute;
    inset-inline-end: 2.5rem;
    background: transparent;
    border: none;
    color: var(--sidebar-text-muted);
    font-size: 1.05rem;
    cursor: pointer;
  }
}

:global(html[dir="rtl"]) .sidebar-search .search-icon {
  left: 0.55rem;
  right: auto;
}

/* Primary Navigation */
.sidebar-primary {
  flex: 1;
  overflow: hidden;
  padding: 0.5rem 0;

  :deep(.ps) {
    height: 100%;
  }
}

.nav-menu {
  padding: 0 0.5rem;
}

/* Footer */
.sidebar-footer {
  padding: 0.8rem;
  border-top: 1px solid rgba(255, 255, 255, 0.07);

  .user-profile {
    display: flex;
    align-items: center;
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 16px;
    padding: 0.6rem;
    transition: background 0.12s ease;

    .user-avatar {
      width: 38px;
      height: 38px;
      font-weight: 600;
      font-size: 0.8rem;
    }

    .user-info {
      margin-inline-start: 0.6rem;
      flex: 1;
      min-width: 0;
      display: flex;
      flex-direction: column;
      margin-top: 0;
      align-items: flex-start;

      .user-name {
        color: var(--sidebar-text);
        font-size: 0.85rem;
        font-weight: 700;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
      }

      .user-role {
        color: var(--sidebar-text-muted);
        font-size: 0.725rem;
      }
    }

    .user-menu {
      color: var(--sidebar-text-muted) !important;
    }
  }
}

.user-menu-icon {
  margin-inline-end: 0.5rem;
  margin-left: 0 !important;
  margin-right: 0 !important;
}

:deep(.user-menu-dropdown) {
  direction: inherit;
  text-align: start;
}

:deep(.user-menu-dropdown .dropdown-item) {
  display: flex;
  align-items: center;
  text-align: start;
}

/* Overlay */
.sidebar-overlay {
  position: fixed;
  top: 0;
  inset-inline-start: 0;
  width: 100%;
  height: 100%;
  background: rgba(15, 23, 42, 0.34);
  backdrop-filter: blur(8px);
  z-index: 1035;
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

/* Nested group adjustments kept minimal but tighter spacings */
.nested-group {
  margin: 0.15rem 0;

  .nested-header {
    display: flex;
    align-items: center;
    padding: 0.5rem 0.9rem;
    color: var(--sidebar-text-muted);
    font-size: 0.82rem;
    cursor: pointer;
    border-radius: 12px;
    transition: all 0.12s ease;
    margin: 0 0.35rem;

    &:hover, &.active {
      color: var(--sidebar-text);
      background: var(--sidebar-surface-strong);
    }

    i {
      margin-inline-end: 0.6rem;
      font-size: 0.95rem;
    }

    .nested-arrow {
      margin-inline-start: auto;
      font-size: 0.7rem;
      transition: transform 0.12s ease;
    }
  }

  :deep(.collapse) {
    margin-top: 0.25rem;
  }
}
</style>
