package com.example.vonic

import com.google.gson.annotations.SerializedName

// Pembungkus umum response Laravel: { "success": true, "message": "...", "data": ... }
data class ApiResponse<T>(
    val success: Boolean? = null,
    val message: String? = null,
    val data: T
)

data class User(
    val id: Int,
    val name: String?,
    val email: String,
    val role: String? = null
)

data class LoginData(
    val token: String,
    val user: User? = null
)

data class Destinasi(
    val id: Int,
    val name: String,
    val description: String? = null,
    val rating: Double? = null,
    @SerializedName("distance_km") val distanceKm: Double? = null,
    @SerializedName("duration_minutes") val durationMinutes: Int? = null,
    val category: String? = null,
    @SerializedName("image_url") val imageUrl: String? = null
)

data class DesainKaos(
    val id: Int,
    val name: String,
    @SerializedName("image_url") val imageUrl: String? = null
)

data class Poll(
    val id: Int,
    val title: String,
    val status: String? = null,
    @SerializedName("start_date") val startDate: String? = null,
    @SerializedName("end_date") val endDate: String? = null,
    @SerializedName("total_voters") val totalVoters: Int? = null,
    val destinations: List<Destinasi>? = null,
    @SerializedName("tshirt_designs") val tshirtDesigns: List<DesainKaos>? = null
)

data class VoteRequest(
    @SerializedName("destination_id") val destinationId: Int,
    @SerializedName("tshirt_design_id") val tshirtDesignId: Int,
    val size: String
)

data class VoteHistory(
    val id: Int,
    @SerializedName("poll_id") val pollId: Int,
    @SerializedName("poll_title") val pollTitle: String? = null,
    val status: String? = null,
    @SerializedName("voted_at") val votedAt: String? = null,
    val winner: Destinasi? = null,
    @SerializedName("winner_tshirt") val winnerTshirt: DesainKaos? = null
)