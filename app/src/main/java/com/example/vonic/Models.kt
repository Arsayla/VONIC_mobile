package com.example.vonic

import com.google.gson.annotations.SerializedName

// Pembungkus umum response Laravel: { "success": true, "message": "...", "data": ... }
data class ApiResponse<T>(
    val success: Boolean? = null,
    val message: String? = null,
    val data: T
)

data class User(
    @SerializedName(value = "id", alternate = ["id_user"]) val id: Int = 0,
    @SerializedName(value = "name", alternate = ["nama"]) val name: String? = null,
    val email: String = "",
    val role: String? = null,
    val pekerjaan: String? = null,
    @SerializedName("unit_kerja") val unitKerja: String? = null,
    @SerializedName("no_telp") val noTelp: String? = null,
    val kategori: String? = null,
    @SerializedName("foto_url") val fotoUrl: String? = null
)

data class LoginData(
    val token: String,
    val user: User? = null
)

data class Destinasi(
    @SerializedName(value = "id_paket", alternate = ["id"]) val id: Int = 0,
    @SerializedName(value = "nama_destinasi", alternate = ["name"]) val name: String = "",
    val lokasi: String? = null,
    val jarak: String? = null,
    @SerializedName("durasi_perjalanan") val durasiPerjalanan: String? = null,
    val benefit: String? = null,
    val harga: Long? = null,
    val kategori: String? = null,
    val provinsi: String? = null,
    val rating: Double? = null,
    @SerializedName("total_kunjungan") val totalKunjungan: Int? = null,
    @SerializedName(value = "foto_url", alternate = ["image_url"]) val imageUrl: String? = null
)

data class DesainKaos(
    @SerializedName(value = "id_kaos", alternate = ["id"]) val id: Int = 0,
    @SerializedName(value = "nama_desain", alternate = ["name"]) val name: String = "",
    @SerializedName(value = "foto_url", alternate = ["image_url"]) val imageUrl: String? = null
)

data class PesertaOption(
    val uid: Int = 0,
    val label: String = ""
)

data class PesertaConfig(
    val question: String? = null,
    val description: String? = null,
    val options: List<PesertaOption>? = null
)

data class KaosConfig(
    val question: String? = null,
    val description: String? = null,
    val sizes: List<String>? = null
)

data class PollConfig(
    val description: String? = null,
    val peserta: PesertaConfig? = null,
    val kaos: KaosConfig? = null
)

data class Poll(
    @SerializedName(value = "id_periode", alternate = ["id"]) val id: Int = 0,
    @SerializedName(value = "nama_periode", alternate = ["title"]) val title: String = "",
    val status: String? = null,
    @SerializedName("is_public") val isPublic: Boolean? = null,
    @SerializedName(value = "tanggal_mulai", alternate = ["start_date"]) val startDate: String? = null,
    @SerializedName(value = "tanggal_selesai", alternate = ["end_date"]) val endDate: String? = null,
    @SerializedName("total_voters") val totalVoters: Int? = null,
    val config: PollConfig? = null,
    @SerializedName(value = "paket_wisata", alternate = ["destinations"]) val destinations: List<Destinasi>? = null,
    @SerializedName(value = "desain_kaos", alternate = ["tshirt_designs"]) val tshirtDesigns: List<DesainKaos>? = null,
    val partisipasi: List<Map<String, Any?>>? = null
)

data class PollPilihanData(
    val periode: Poll,
    @SerializedName("sudah_memilih") val sudahMemilih: Boolean = false
)

data class VoteSizeItem(
    @SerializedName("kode_ukuran") val kodeUkuran: String,
    val jumlah: Int = 1
)

data class VoteRequest(
    @SerializedName("id_paket") val idPaket: Int,
    @SerializedName("id_kaos") val idKaos: Int,
    @SerializedName("pilihan_kelompok") val pilihanKelompok: String? = null,
    val ukuran: List<VoteSizeItem>
)

data class UkuranKaosKode(
    @SerializedName("id_ukuran") val idUkuran: Int = 0,
    @SerializedName("kode_ukuran") val kodeUkuran: String = ""
)

data class DetailUkuranVoteItem(
    @SerializedName("id_detail") val idDetail: Int = 0,
    val jumlah: Int = 0,
    @SerializedName("ukuran_kaos") val ukuranKaos: UkuranKaosKode? = null
)

data class VoteHistory(
    @SerializedName(value = "id_vote", alternate = ["id"]) val id: Int = 0,
    @SerializedName(value = "id_periode", alternate = ["poll_id"]) val pollId: Int = 0,
    @SerializedName("pilihan_kelompok") val pilihanKelompok: String? = null,
    @SerializedName(value = "waktu_submit", alternate = ["voted_at"]) val votedAt: String? = null,
    @SerializedName("periode_polling") val periodePolling: Poll? = null,
    @SerializedName(value = "paket_wisata", alternate = ["winner"]) val paketWisata: Destinasi? = null,
    @SerializedName(value = "desain_kaos", alternate = ["winner_tshirt"]) val desainKaos: DesainKaos? = null,
    @SerializedName("detail_ukuran") val detailUkuran: List<DetailUkuranVoteItem>? = null
)

data class NotifikasiItem(
    val id: Int = 0,
    val title: String = "",
    val message: String = "",
    val link: String? = null,
    val read: Boolean = false,
    val time: String? = null,
    @SerializedName("created_at") val createdAt: String? = null
)

data class NotifikasiResponse(
    val success: Boolean? = null,
    @SerializedName("unread_count") val unreadCount: Int = 0,
    val data: List<NotifikasiItem> = emptyList()
)
