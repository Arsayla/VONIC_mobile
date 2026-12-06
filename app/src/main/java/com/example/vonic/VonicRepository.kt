package com.example.vonic

object VonicRepository {
    private val api get() = ApiClient.api

    suspend fun login(emailOrToken: String, password: String? = null): Result<LoginData> = runCatching {
        val body = if (!emailOrToken.contains("@")) {
            mapOf("id_token" to emailOrToken)
        } else if (password != null) {
            mapOf("email" to emailOrToken, "password" to password)
        } else {
            mapOf("email" to emailOrToken)
        }
        val res = api.login(body)
        ApiClient.token = res.data.token
        res.data
    }

    suspend fun logout(): Result<Unit> = runCatching {
        api.logout()
        Unit
    }

    suspend fun me(): Result<User> = runCatching { api.me().data }

    suspend fun updateProfile(
        nama: String,
        noTelp: String?,
        pekerjaan: String?,
        unitKerja: String?
    ): Result<User> = runCatching {
        val body = mapOf(
            "nama" to nama,
            "no_telp" to noTelp,
            "pekerjaan" to pekerjaan,
            "unit_kerja" to unitKerja
        )
        api.updateProfile(body).data
    }

    suspend fun polls(): Result<List<Poll>> = runCatching { api.polling().data }

    suspend fun pollPilihan(id: Int): Result<PollPilihanData> = runCatching { api.pollingPilihan(id).data }

    suspend fun pollHasil(id: Int): Result<Map<String, Any?>> = runCatching { api.pollingHasil(id).data }

    suspend fun vote(pollId: Int, request: VoteRequest): Result<Map<String, Any?>> =
        runCatching { api.vote(pollId, request).data }

    suspend fun history(): Result<List<VoteHistory>> = runCatching { api.history().data }

    suspend fun notifications(limit: Int = 10): Result<NotifikasiResponse> =
        runCatching { api.notifications(limit) }

    suspend fun markAllNotificationsRead(): Result<Unit> = runCatching {
        api.markAllNotificationsRead()
        Unit
    }
}
