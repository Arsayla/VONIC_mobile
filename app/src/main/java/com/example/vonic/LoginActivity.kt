package com.example.vonic

import android.content.Intent
import android.graphics.Color
import android.graphics.drawable.ColorDrawable
import android.os.Bundle
import android.view.View
import android.widget.Toast
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity
import androidx.core.view.ViewCompat
import androidx.core.view.WindowCompat
import androidx.core.view.WindowInsetsCompat
import androidx.core.view.updatePadding
import androidx.lifecycle.lifecycleScope
import com.example.vonic.databinding.ActivityLoginBinding
import com.example.vonic.databinding.DialogLoginEmailBinding
import com.google.android.material.snackbar.Snackbar
import kotlinx.coroutines.launch
import org.json.JSONObject
import retrofit2.HttpException
import java.net.ConnectException
import java.net.SocketTimeoutException
import java.net.UnknownHostException

class LoginActivity : AppCompatActivity() {

    private lateinit var binding: ActivityLoginBinding
    private lateinit var googleAuthHelper: GoogleAuthHelper

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)

        // Auto-login jika token sudah ada di TokenStore
        if (TokenStore.load(this) != null) {
            goToMain()
            return
        }

        binding = ActivityLoginBinding.inflate(layoutInflater)
        setContentView(binding.root)

        WindowCompat.getInsetsController(window, window.decorView).apply {
            isAppearanceLightStatusBars = true
            isAppearanceLightNavigationBars = true
        }

        googleAuthHelper = GoogleAuthHelper(this)
        setupWindowInsets()

        binding.btnLoginWithEmail.setOnClickListener {
            loginWithSso()
        }
    }

    private fun setupWindowInsets() {
        ViewCompat.setOnApplyWindowInsetsListener(binding.root) { _, insets ->
            val systemBars = insets.getInsets(WindowInsetsCompat.Type.systemBars())
            binding.headerInstitusi.updatePadding(top = systemBars.top + 24)
            binding.tvFooter.updatePadding(bottom = systemBars.bottom + 12)
            insets
        }
    }

    private fun setLoading(isLoading: Boolean) {
        binding.pbLoginLoading.visibility = if (isLoading) View.VISIBLE else View.GONE
        binding.tvBtnLogin.visibility = if (isLoading) View.INVISIBLE else View.VISIBLE
        binding.ivBtnLogin.visibility = if (isLoading) View.INVISIBLE else View.VISIBLE
        binding.btnLoginWithEmail.isEnabled = !isLoading
    }

    private fun loginWithSso() {
        lifecycleScope.launch {
            setLoading(true)
            try {
                var ssoError: String? = null
                val idToken = try {
                    googleAuthHelper.getGoogleIdToken()
                } catch (e: Exception) {
                    android.util.Log.e("VonicSSO", "Google SSO gagal", e)
                    ssoError = "${e.javaClass.simpleName}: ${e.localizedMessage ?: "tanpa pesan"}"
                    null
                }

                if (!idToken.isNullOrEmpty()) {
                    executeBackendLogin(emailOrToken = idToken, password = "sso")
                } else {
                    val detail = if (ssoError != null) {
                        "Google SSO gagal dijalankan.\n($ssoError)"
                    } else {
                        "Google SSO dibatalkan atau tidak mengembalikan token."
                    }
                    showSsoOptionDialog(detail)
                }
            } finally {
                setLoading(false)
            }
        }
    }

    private suspend fun executeBackendLogin(emailOrToken: String, password: String) {
        VonicRepository.login(emailOrToken, password)
            .onSuccess { loginData ->
                val resolvedEmail = loginData.user?.email?.takeIf { it.isNotBlank() }
                    ?: if (emailOrToken.contains("@")) emailOrToken else ""
                saveSessionAndProceed(
                    token = loginData.token,
                    userName = loginData.user?.name
                        ?: resolvedEmail.substringBefore("@").replace(".", " ").split(" ")
                            .joinToString(" ") { it.replaceFirstChar { char -> char.uppercase() } },
                    userEmail = resolvedEmail
                )
            }
            .onFailure { e ->
                when (e) {
                    is ConnectException -> showNetworkErrorDialog(
                        "Tidak dapat terhubung ke server database.\n\nPastikan backend Laravel Anda sudah dinyalakan."
                    )
                    is UnknownHostException -> showNetworkErrorDialog(
                        "Host server tidak ditemukan. Periksa koneksi / BASE_URL."
                    )
                    is SocketTimeoutException -> showNetworkErrorDialog(
                        "Koneksi ke server timeout. Silakan coba lagi."
                    )
                    is HttpException -> {
                        val errorString = e.response()?.errorBody()?.string()
                        val parsedMsg = try {
                            JSONObject(errorString ?: "").optString("message", "Login gagal (${e.code()})")
                        } catch (_: Exception) {
                            "Login gagal (HTTP ${e.code()})"
                        }
                        Snackbar.make(binding.root, parsedMsg, Snackbar.LENGTH_LONG).show()
                    }
                    else -> {
                        Snackbar.make(
                            binding.root,
                            "Error: ${e.localizedMessage ?: e.javaClass.simpleName}",
                            Snackbar.LENGTH_LONG
                        ).show()
                    }
                }
            }
    }

    private fun showSsoOptionDialog(detailMsg: String) {
        showEmailLoginDialog()
    }

    private fun showEmailLoginDialog() {
        VonicDialog.showEmailLogin(this) { email ->
            lifecycleScope.launch {
                setLoading(true)
                try {
                    executeBackendLogin(emailOrToken = email, password = "sso")
                } finally {
                    setLoading(false)
                }
            }
        }
    }

    private fun showNetworkErrorDialog(message: String) {
        VonicDialog.showConfirm(
            activity = this,
            title = "Koneksi Database Gagal",
            message = message,
            positiveText = "Coba Lagi",
            negativeText = "Tutup",
            isDanger = false
        ) {
            loginWithSso()
        }
    }

    private fun saveSessionAndProceed(token: String, userName: String, userEmail: String = "") {
        TokenStore.save(this, token)
        getSharedPreferences("vonic_prefs", MODE_PRIVATE)
            .edit()
            .putString("user_name", userName)
            .putString("user_email", userEmail)
            .apply()

        Toast.makeText(this, "Login berhasil. Selamat datang!", Toast.LENGTH_SHORT).show()
        goToMain()
    }

    private fun goToMain() {
        startActivity(
            Intent(this, MainActivity::class.java).apply {
                flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_CLEAR_TASK
            }
        )
        finish()
    }
}
