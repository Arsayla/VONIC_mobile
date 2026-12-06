package com.example.vonic

import android.content.Intent
import android.graphics.BitmapFactory
import android.os.Bundle
import android.widget.EditText
import android.widget.LinearLayout
import android.widget.Toast
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity
import androidx.core.view.ViewCompat
import androidx.core.view.WindowInsetsCompat
import androidx.core.view.updatePadding
import androidx.lifecycle.lifecycleScope
import com.example.vonic.databinding.ActivityProfileBinding
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext
import java.net.URL

class ProfileActivity : AppCompatActivity() {

    private lateinit var binding: ActivityProfileBinding
    private var currentUser: User? = null

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)

        if (TokenStore.load(this) == null) {
            startActivity(Intent(this, LoginActivity::class.java).apply {
                flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TASK
            })
            finish()
            return
        }

        binding = ActivityProfileBinding.inflate(layoutInflater)
        setContentView(binding.root)

        setupWindowInsets()
        setupActions()
        loadProfile()
    }

    private fun setupWindowInsets() {
        val originalHeaderPaddingTop = binding.headerBar.paddingTop

        ViewCompat.setOnApplyWindowInsetsListener(binding.root) { _, insets ->
            val systemBars = insets.getInsets(WindowInsetsCompat.Type.systemBars())
            binding.headerBar.updatePadding(
                top = originalHeaderPaddingTop + systemBars.top
            )
            binding.scrollProfile.updatePadding(
                bottom = systemBars.bottom
            )
            insets
        }
    }

    private fun loadProfile() {
        lifecycleScope.launch {
            VonicRepository.me()
                .onSuccess { user ->
                    currentUser = user
                    bindUser(user)
                }
                .onFailure {
                    Toast.makeText(this@ProfileActivity, "Gagal memuat profil dari server", Toast.LENGTH_SHORT).show()
                }
        }
    }

    private fun bindUser(user: User) {
        val displayName = user.name?.takeIf { it.isNotBlank() } ?: "-"
        binding.tvProfileName.text = displayName
        binding.tvProfileEmail.text = user.email.ifBlank { "-" }
        binding.tvProfileJob.text = user.pekerjaan?.takeIf { it.isNotBlank() } ?: "-"
        binding.tvProfileUnit.text = user.unitKerja?.takeIf { it.isNotBlank() } ?: "-"
        binding.tvProfilePhone.text = user.noTelp?.takeIf { it.isNotBlank() } ?: "-"

        if (!user.fotoUrl.isNullOrBlank()) {
            lifecycleScope.launch {
                val bmp = withContext(Dispatchers.IO) {
                    runCatching {
                        URL(user.fotoUrl).openStream().use { BitmapFactory.decodeStream(it) }
                    }.getOrNull()
                }
                if (bmp != null) {
                    binding.ivProfilePicture.setImageBitmap(bmp)
                }
            }
        }

        getSharedPreferences("vonic_prefs", MODE_PRIVATE).edit()
            .putString("user_name", displayName)
            .putString("user_email", user.email)
            .apply()
    }

    private fun setupActions() {
        binding.btnBack.setOnClickListener {
            finish()
        }

        binding.btnEditProfile.setOnClickListener {
            showEditProfileDialog()
        }

        binding.btnLogout.setOnClickListener {
            showLogoutConfirmationDialog()
        }
    }

    private fun showEditProfileDialog() {
        VonicDialog.showEditProfile(this, currentUser) { nama, noTelp, pekerjaan, unitKerja ->
            lifecycleScope.launch {
                VonicRepository.updateProfile(
                    nama = nama,
                    noTelp = noTelp,
                    pekerjaan = pekerjaan,
                    unitKerja = unitKerja
                ).onSuccess { updated ->
                    currentUser = updated
                    bindUser(updated)
                    VonicDialog.showFlash(
                        activity = this@ProfileActivity,
                        message = "Profil berhasil diperbarui.",
                        type = VonicDialog.FlashType.SUCCESS
                    )
                }.onFailure { e ->
                    VonicDialog.showFlash(
                        activity = this@ProfileActivity,
                        message = "Gagal memperbarui profil: ${e.localizedMessage}",
                        type = VonicDialog.FlashType.ERROR
                    )
                }
            }
        }
    }

    private fun showLogoutConfirmationDialog() {
        VonicDialog.showConfirm(
            activity = this,
            title = "Konfirmasi Keluar",
            message = "Apakah Anda yakin ingin keluar dari akun Vonic?",
            positiveText = "Ya, Keluar",
            negativeText = "Batal",
            isDanger = true
        ) {
            lifecycleScope.launch {
                VonicRepository.logout()
                TokenStore.clear(this@ProfileActivity)
                getSharedPreferences("vonic_prefs", MODE_PRIVATE).edit().clear().apply()
                val intent = Intent(this@ProfileActivity, LoginActivity::class.java).apply {
                    flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TASK
                }
                startActivity(intent)
                finish()
            }
        }
    }
}
