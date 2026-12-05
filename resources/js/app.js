import '@tabler/core/dist/js/tabler.min.js'
import Alpine from 'alpinejs'

window.Alpine = Alpine

Alpine.start()

document.querySelectorAll('.page-body input[placeholder^="Cari"]').forEach((input) => {
    if (input.id === 'searchGuardian' || input.hasAttribute('oninput') || input.hasAttribute('onkeyup')) {
        return
    }

    const table = input.closest('.card')?.querySelector('table')
    const rows = table ? Array.from(table.querySelectorAll('tbody tr')) : []

    if (rows.length === 0) {
        return
    }

    input.addEventListener('input', () => {
        const query = input.value.trim().toLocaleLowerCase()

        rows.forEach((row) => {
            row.hidden = !row.textContent.toLocaleLowerCase().includes(query)
        })
    })
})
