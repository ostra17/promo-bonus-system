<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>iGaming Promo Manager</title>
    <script src="https://unpkg.com/vue@3/dist/vue.global.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-white min-h-screen p-8">

    <div id="app" class="max-w-4xl mx-auto space-y-6">
        
        <!-- Header & Balance -->
        <div class="flex justify-between items-center bg-gray-800 p-6 rounded-xl border border-gray-700 shadow-lg">
            <div>
                <h1 class="text-2xl font-bold">Гравець: @{{ user.name }}</h1>
                <p class="text-sm text-gray-400">@{{ user.email }}</p>
            </div>
            <div class="text-right">
                <span class="text-xs text-gray-400 block uppercase font-semibold">Ваш Баланс</span>
                <span class="text-3xl font-extrabold text-green-400">@{{ formatCurrency(balance) }}</span>
            </div>
        </div>

        <!-- Form Claim Promo -->
        <div class="bg-gray-800 p-6 rounded-xl border border-gray-700 shadow-lg">
            <h2 class="text-xl font-bold mb-4">Активація Промокоду</h2>
            <form @submit.prevent="claimPromo" class="flex gap-4">
                <input v-model="promoCode" type="text" placeholder="Введіть код (напр. WELCOME100)" 
                       class="flex-1 px-4 py-3 bg-gray-700 border border-gray-600 rounded-lg text-white focus:outline-none focus:border-blue-500 uppercase font-mono" 
                       :disabled="loading">
                <button type="submit" :disabled="loading || !promoCode" 
                        class="px-6 py-3 bg-blue-600 hover:bg-blue-500 disabled:bg-gray-600 rounded-lg font-bold transition">
                    <span v-if="loading">Обробка...</span>
                    <span v-else>Застосувати</span>
                </button>
            </form>

            <!-- Status Alert -->
            <div v-if="message.text" :class="message.isError ? 'bg-red-900/50 border-red-500 text-red-200' : 'bg-green-900/50 border-green-500 text-green-200'" 
                 class="mt-4 p-4 rounded-lg border text-sm">
                @{{ message.text }}
            </div>
        </div>

        <!-- History Table -->
        <div class="bg-gray-800 p-6 rounded-xl border border-gray-700 shadow-lg">
            <div class="flex justify-between items-center mb-4">
                <h2 class="text-xl font-bold">Історія Застосувань</h2>
                <select v-model="statusFilter" @change="fetchHistory" class="bg-gray-700 border border-gray-600 rounded-lg px-3 py-1.5 text-sm">
                    <option value="">Всі статуси</option>
                    <option value="claimed">Застосовані (Claimed)</option>
                    <option value="revoked">Скасовані (Revoked)</option>
                </select>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-gray-300">
                    <thead class="bg-gray-700 text-gray-400 uppercase text-xs">
                        <tr>
                            <th class="p-3">Дата</th>
                            <th class="p-3">Промокод</th>
                            <th class="p-3">Сума</th>
                            <th class="p-3">Статус</th>
                            <th class="p-3 text-right">Дія</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="item in history" :key="item.id" class="border-b border-gray-700">
                            <td class="p-3">@{{ formatDate(item.created_at) }}</td>
                            <td class="p-3 font-mono font-bold">@{{ item.promocode ? item.promocode.code : 'N/A' }}</td>
                            <td class="p-3 text-green-400">+@{{ formatCurrency(item.bonus_amount) }}</td>
                            <td class="p-3">
                                <span :class="item.status === 'claimed' ? 'bg-green-900/80 text-green-300' : 'bg-red-900/80 text-red-300'" 
                                      class="px-2.5 py-1 rounded-full text-xs font-semibold">
                                    @{{ item.status }}
                                </span>
                            </td>
                            <td class="p-3 text-right">
                                <button v-if="item.status === 'claimed'" @click="revokeClaim(item.id)" 
                                        class="px-3 py-1 bg-red-600 hover:bg-red-500 text-white rounded text-xs font-semibold transition">
                                    Скасувати
                                </button>
                                <span v-else class="text-gray-500 text-xs">—</span>
                            </td>
                        </tr>
                        <tr v-if="history.length === 0">
                            <td colspan="5" class="p-4 text-center text-gray-500">Записи відсутні</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

    </div>

    <script>
        const { createApp } = Vue;

        createApp({
            data() {
                return {
                    user: { name: 'Test Player', email: 'player@example.com' },
                    balance: 100.00,
                    promoCode: '',
                    statusFilter: '',
                    history: [],
                    loading: false,
                    message: { text: '', isError: false }
                }
            },
            mounted() {
                axios.defaults.headers.common['Accept'] = 'application/json';
                this.fetchHistory();
            },
            methods: {
                async fetchHistory() {
                    try {
                        const res = await axios.get(`/api/promo/history?status=${this.statusFilter}`);
                        this.history = res.data.history.data;
                        this.balance = res.data.current_balance;
                    } catch (err) {
                        console.error(err);
                    }
                },
                async claimPromo() {
                    this.loading = true;
                    this.message = { text: '', isError: false };

                    try {
                        const res = await axios.post('/api/promo/claim', { code: this.promoCode });
                        this.message = { text: res.data.message, isError: false };
                        this.balance = res.data.new_balance;
                        this.promoCode = '';
                        this.fetchHistory();
                    } catch (err) {
                        const msg = err.response && err.response.data.message ? err.response.data.message : 'Помилка при активації';
                        this.message = { text: msg, isError: true };
                    } finally {
                        this.loading = false;
                    }
                },
                async revokeClaim(claimId) {
                    if (!confirm('Ви впевнені, що хочете скасувати цей бонус? Суму буде списано з балансу.')) return;

                    try {
                        const res = await axios.patch(`/api/promo/${claimId}/revoke`);
                        alert(res.data.message);
                        this.balance = res.data.new_balance;
                        this.fetchHistory();
                    } catch (err) {
                        const msg = err.response && err.response.data.message ? err.response.data.message : 'Помилка при скасуванні';
                        alert(msg);
                    }
                },
                formatCurrency(val) {
                    return '$' + parseFloat(val || 0).toFixed(2);
                },
                formatDate(dateStr) {
                    return new Date(dateStr).toLocaleString('uk-UA');
                }
            }
        }).mount('#app');
    </script>
</body>
</html>