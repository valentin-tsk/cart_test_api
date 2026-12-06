<script setup>
import { ref, onMounted } from 'vue';

const products = ref([]);
const promocodes = ref([]);
const cart = ref({});
const isRegistered = ref(true);
const deliveryType = ref('standard');
const promocode = ref('WINTER10');
const currentTime = ref('2026-12-10T12:00');

const result = ref(null);
const error = ref(null);
const loading = ref(false);

onMounted(async () => {
  try {
    const res = await fetch('/api/catalog');
    const data = await res.json();
    products.value = data.products || [];
    promocodes.value = data.promocodes || [];
    if (products.value.length > 0) {
      cart.value[products.value[0].id] = 1;
    }
  } catch (e) {
    error.value = 'Не удалось загрузить каталог товаров.';
  }
});

function updateQty(productId, delta) {
  const next = (cart.value[productId] || 0) + delta;
  if (next <= 0) {
    delete cart.value[productId];
  } else {
    cart.value[productId] = next;
  }
}

async function calculateCart() {
  loading.value = true;
  error.value = null;
  result.value = null;

  const items = Object.entries(cart.value).map(([product_id, quantity]) => ({
    product_id,
    quantity,
  }));

  try {
    const res = await fetch('/api/cart/calculate', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        items,
        is_registered: isRegistered.value,
        delivery_type: deliveryType.value,
        promocode: promocode.value.trim() || null,
        current_time: currentTime.value ? `${currentTime.value}:00+03:00` : null,
      }),
    });
    const data = await res.json();
    if (!res.ok) {
      error.value = data.error || 'Ошибка расчёта.';
    } else {
      result.value = data;
    }
  } catch (e) {
    error.value = 'Сетевая ошибка при обращении к API.';
  } finally {
    loading.value = false;
  }
}
</script>

<template>
  <main class="container">
    <h1 class="page-title">Калькулятор корзины</h1>

    <div class="grid">
      <section class="card">
        <h2 class="section-title">1. Каталог товаров</h2>
        <div v-for="p in products" :key="p.id" class="product-row">
          <div>
            <strong>{{ p.name }}</strong>
            <div class="muted">{{ p.price }} ₽ · {{ p.legal_entity_id }}</div>
          </div>
          <div class="qty-controls">
            <button type="button" class="qty-btn" @click="updateQty(p.id, -1)">−</button>
            <span class="qty-value">{{ cart[p.id] || 0 }}</span>
            <button type="button" class="qty-btn" @click="updateQty(p.id, 1)">+</button>
          </div>
        </div>

        <h2 class="section-title section-title--spaced">2. Параметры заказа</h2>
        <label class="field field--checkbox">
          <input type="checkbox" v-model="isRegistered" />
          <span>Зарегистрированный покупатель (базовая скидка 5%)</span>
        </label>

        <label class="field">
          <span>Тип доставки:</span>
          <select v-model="deliveryType" class="input">
            <option value="standard">Стандартная (350 ₽, бесплатно от 5000 ₽)</option>
            <option value="express">Экспресс (900 ₽, всегда платно)</option>
          </select>
        </label>

        <label class="field">
          <span>Промокод (доступны: {{ promocodes.join(', ') }}):</span>
          <input type="text" v-model="promocode" class="input" placeholder="Например, WINTER10" />
        </label>

        <label class="field">
          <span>Текущее время (Europe/Moscow):</span>
          <input type="datetime-local" v-model="currentTime" class="input" />
        </label>

        <button type="button" class="btn-primary" :disabled="loading" @click="calculateCart">
          {{ loading ? 'Считаем...' : 'Рассчитать корзину' }}
        </button>
      </section>

      <section class="card">
        <h2 class="section-title">3. Детализация расчёта</h2>
        <div v-if="error" class="alert">{{ error }}</div>

        <div v-if="result">
          <table class="result-table">
            <thead>
            <tr>
              <th>Товар</th>
              <th>Кол-во</th>
              <th>Цена</th>
              <th>Скидки</th>
              <th>Сумма</th>
            </tr>
            </thead>
            <tbody>
            <tr v-for="item in result.items" :key="`${item.product_id}-${item.is_gift}`">
              <td>
                {{ item.name }}
                <span v-if="item.is_gift" class="badge">Подарок</span>
              </td>
              <td>{{ item.quantity }}</td>
              <td>
                <s v-if="item.original_unit_price > item.final_unit_price" class="muted">
                  {{ item.original_unit_price }} ₽
                </s>
                {{ item.final_unit_price }} ₽
              </td>
              <td>
                база {{ item.applied_discounts.base_percent }}% /
                промо {{ item.applied_discounts.promocode_percent }}%
              </td>
              <td><strong>{{ item.line_total }} ₽</strong></td>
            </tr>
            </tbody>
          </table>

          <div class="summary">
            <div>Товары со скидками: <strong>{{ result.summary.items_total }} ₽</strong></div>
            <div>Доставка ({{ result.summary.shipping_type }}): <strong>{{ result.summary.shipping_cost }} ₽</strong></div>
            <div class="summary-grand">Итого к оплате: <strong>{{ result.summary.grand_total }} ₽</strong></div>
          </div>

          <h3 class="section-title section-title--spaced">Разбивка платежей по юрлицам</h3>
          <ul class="payments-list">
            <li v-for="pay in result.payments" :key="pay.legal_entity_id">
              {{ pay.legal_entity_name }}: <strong>{{ pay.amount }} ₽</strong>
            </li>
          </ul>
        </div>
        <p v-else-if="!error" class="muted">Выберите товары и нажмите «Рассчитать корзину».</p>
      </section>
    </div>
  </main>
</template>

<style scoped lang="scss" src="./assets/styles/cart.scss"></style>