package com.example.vonic

import retrofit2.http.Body
import retrofit2.http.GET
import retrofit2.http.POST
import retrofit2.http.Path

interface VonicApi {
    @POST("login")
    suspend fun login(@Body body: Map<String, String>): ApiResponse<LoginData>

    @GET("me")
    suspend fun me(): ApiResponse<User>

    @GET("polling")
    suspend fun polling(): ApiResponse<List<Poll>>

    @GET("polling/{id}")
    suspend fun pollingDetail(@Path("id") id: Int): ApiResponse<Poll>

    @POST("polling/{id}/vote")
    suspend fun vote(@Path("id") id: Int, @Body body: VoteRequest): ApiResponse<VoteHistory>

    @GET("history")
    suspend fun history(): ApiResponse<List<VoteHistory>>
}