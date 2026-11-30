package com.example.vonic

import android.content.Intent
import android.os.Bundle
import android.widget.Toast
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity
import androidx.core.view.ViewCompat
import androidx.core.view.WindowInsetsCompat
import androidx.core.view.updatePadding
import com.example.vonic.databinding.ActivityProfileBinding

class ProfileActivity : AppCompatActivity() {

    private lateinit var binding: ActivityProfileBinding

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        binding = ActivityProfileBinding.inflate(layoutInflater)
        setContentView(binding.root)

        setupWindowInsets()
        setupActions()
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

    private fun setupActions() {
        // Tombol Kembali (Kembali ✕)
        binding.btnBack.setOnClickListener {
            finish()
        }

        // Tombol Notifikasi
        binding.btnNotification.setOnClickListener {
            Toast.makeText(this, "Tidak ada notifikasi baru", Toast.LENGTH_SHORT).show()
        }

        // Tombol Edit Profile
        binding.btnEditProfile.setOnClickListener {
            Toast.makeText(this, "Fitur Edit Profile akan segera hadir", Toast.LENGTH_SHORT).show()
        }

        // Tombol Log Out
        binding.btnLogout.setOnClickListener {
            showLogoutConfirmationDialog()
        }
    }

    private fun showLogoutConfirmationDialog() {
        VonicDialog.showConfirm(
            activity = this,
            title = "Konfirmasi Log Out",
            message = "Apakah Anda yakin ingin keluar dari akun Anda?",
            positiveText = "Ya, Keluar",
            negativeText = "Batal",
            isDanger = true
        ) {
            TokenStore.clear(this)
            val intent = Intent(this, LoginActivity::class.java).apply {
                flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TASK
            }
            startActivity(intent)
            finish()
        }
    }
}


