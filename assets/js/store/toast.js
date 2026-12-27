import {defineStore} from "pinia";
import {ref} from "vue";

export const useToastStore = defineStore('toast', () => {
    const toasts = ref([])
    let nextId = 0

    const dismiss = (id) => {
        toasts.value = toasts.value.filter(toast => toast.id !== id)
    }

    const notify = (message, type = 'success') => {
        const id = nextId++
        toasts.value.push({id, message, type})
        setTimeout(() => dismiss(id), 3000)
    }

    return {toasts, notify, dismiss}
})
