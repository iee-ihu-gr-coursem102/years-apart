import { http } from './http.js'

export async function updateNickname(nickname) {
    const response = await http('/api/profile/nickname', {
        method: 'PATCH',
        body: { nickname },
    })
    return response.data
}

export async function changePassword(form) {
    await http('/api/profile/password', {
        method: 'PATCH',
        body: form,
    })
}

export async function deleteAccount(body) {
    await http('/api/profile', {
        method: 'DELETE',
        body,
    })
}