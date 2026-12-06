package com.example.vonic

import retrofit2.http.Body
import retrofit2.http.GET
import retrofit2.http.POST
import retrofit2.http.Path
import retrofit2.http.Query

interface VonicApi {
    @POST("login")
    suspend fun login(@Body body: Map<String, String>): ApiResponse<LoginData>

    @POST("logout")
    suspend fun logout(): ApiResponse<Any?>

    @GET("profile")
    suspend fun me(): ApiResponse<User>

    @POST("profile")
    suspend fun updateProfile(@Body body: Map<String, String?>): ApiResponse<User>

    @GET("polling")
    suspend fun polling(): ApiResponse<List<Poll>>

    @GET("polling/{id}/pilihan")
    suspend fun pollingPilihan(@Path("id") id: Int): ApiResponse<PollPilihanData>

    @GET("polling/{id}/hasil")
    suspend fun pollingHasil(@Path("id") id: Int): ApiResponse<Map<String, Any?>>

    @POST("polling/{id}/vote")
    suspend fun vote(@Path("id") id: Int, @Body body: VoteRequest): ApiResponse<Map<String, Any?>>

    @GET("riwayat-voting")
    suspend fun history(): ApiResponse<List<VoteHistory>>

    @GET("notifikasi")
    suspend fun notifications(@Query("limit") limit: Int = 10): NotifikasiResponse

    @POST("notifikasi/{id}/read")
    suspend fun markNotificationRead(@Path("id") id: Int): ApiResponse<Any?>

    @POST("notifikasi/read-all")
    suspend fun markAllNotificationsRead(): ApiResponse<Any?>
}
