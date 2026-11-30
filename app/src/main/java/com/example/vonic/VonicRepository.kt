package com.example.vonic

object VonicRepository {
    private val api get() = ApiClient.api

    suspend fun login(email: String): Result<LoginData> = runCatching {
        val res = api.login(mapOf("email" to email))
        ApiClient.token = res.data.token
        res.data
    }

    suspend fun me(): Result<User> = runCatching { api.me().data }

    suspend fun polls(): Result<List<Poll>> = runCatching { api.polling().data }

    suspend fun pollDetail(id: Int): Result<Poll> = runCatching { api.pollingDetail(id).data }

    suspend fun vote(pollId: Int, request: VoteRequest): Result<VoteHistory> =
        runCatching { api.vote(pollId, request).data }

    suspend fun history(): Result<List<VoteHistory>> = runCatching { api.history().data }
}