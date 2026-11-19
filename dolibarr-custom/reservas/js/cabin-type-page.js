(function () {
	var form = document.querySelector('form');
	if (!form) return;

	var nightlyRate = form.querySelector('[name="price_per_night"]');
	var breakfastRate = form.querySelector('[name="breakfast_price"]');
	var total = document.getElementById('cabin-nightly-total');
	if (!nightlyRate || !breakfastRate || !total) return;

	function updateTotal() {
		total.value = ((parseFloat(nightlyRate.value) || 0) + (parseFloat(breakfastRate.value) || 0)).toFixed(2);
	}

	nightlyRate.addEventListener('input', updateTotal);
	breakfastRate.addEventListener('input', updateTotal);
	updateTotal();
})();
