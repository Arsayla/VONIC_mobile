package com.example.vonic

import android.content.Intent
import android.graphics.Color
import android.graphics.drawable.ColorDrawable
import android.os.Bundle
import android.view.LayoutInflater
import android.view.View
import android.widget.Toast
import androidx.appcompat.app.AlertDialog
import androidx.appcompat.app.AppCompatActivity
import androidx.core.view.ViewCompat
import androidx.core.view.WindowInsetsCompat
import androidx.core.view.updatePadding
import androidx.lifecycle.lifecycleScope
import com.example.vonic.databinding.ActivityLoginBinding
import com.example.vonic.databinding.DialogLoginEmailBinding
import kotlinx.coroutines.launch

class LoginActivity : AppCompatActivity() {

    private lateinit var binding: ActivityLoginBinding

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        
        // Auto-login jika token sudah ada di TokenStore
        if (TokenStore.load(this) != null) {
            startActivity(Intent(this, MainActivity::class.java))
            finish()
            return
        }

        binding = ActivityLoginBinding.inflate(layoutInflater)
        setContentView(binding.root)

        setupWindowInsets()

        binding.btnLoginWithEmail.setOnClickListener {
            showEmailInputDialog()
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

    private fun isUgmEmail(email: String) =
        Regex("^[A-Za-z0-9._%+-]+@mail\\.ugm\\.ac\\.id$", RegexOption.IGNORE_CASE).matches(email.trim())

    private fun showEmailInputDialog() {
        val dialogBinding = DialogLoginEmailBinding.inflate(LayoutInflater.from(this))
        val dialog = AlertDialog.Builder(this)
            .setView(dialogBinding.root)
            .create()

        dialog.window?.setBackgroundDrawable(ColorDrawable(Color.TRANSPARENT))

        dialogBinding.btnCloseDialog.setOnClickListener {
            dialog.dismiss()
        }

        dialogBinding.btnCancelDialog.setOnClickListener {
            dialog.dismiss()
        }

        dialogBinding.btnSubmitEmail.setOnClickListener {
            val email = dialogBinding.etEmail.text.toString().trim()
            doLogin(email, dialogBinding, dialog)
        }

        dialog.show()
    }

    private fun doLogin(email: String, dialogBinding: DialogLoginEmailBinding, dialog: AlertDialog) {
        if (!isUgmEmail(email)) {
            dialogBinding.tvDialogError.text = "Gunakan format email @mail.ugm.ac.id"
            dialogBinding.tvDialogError.visibility = View.VISIBLE
            return
        }

        dialogBinding.tvDialogError.visibility = View.GONE
        dialogBinding.pbLoading.visibility = View.VISIBLE
        dialogBinding.tvBtnSubmit.visibility = View.GONE
        dialogBinding.btnSubmitEmail.isEnabled = false

        lifecycleScope.launch {
            VonicRepository.login(email.lowercase())
                .onSuccess { loginData ->
                    TokenStore.save(this@LoginActivity, loginData.token)
                    
                    // Simpan nama user jika ada di response
                    val prefs = getSharedPreferences("vonic_prefs", MODE_PRIVATE)
                    val nama = loginData.user?.name ?: email.substringBefore("@").replace(".", " ").split(" ")
                        .joinToString(" ") { it.replaceFirstChar { char -> char.uppercase() } }
                    prefs.edit().putString("user_name", nama).apply()

                    Toast.makeText(this@LoginActivity, "Login berhasil. Selamat datang!", Toast.LENGTH_SHORT).show()
                    dialog.dismiss()

                    startActivity(Intent(this@LoginActivity, MainActivity::class.java))
                    finish()
                }
                .onFailure { e ->
                    dialogBinding.pbLoading.visibility = View.GONE
                    dialogBinding.tvBtnSubmit.visibility = View.VISIBLE
                    dialogBinding.btnSubmitEmail.isEnabled = true

                    val msg = if (e is retrofit2.HttpException && (e.code() == 422 || e.code() == 404)) {
                        "Email tidak terdaftar sebagai pemilih"
                    } else {
                        "Gagal terhubung ke server (${e.localizedMessage})"
                    }
                    dialogBinding.tvDialogError.text = msg
                    dialogBinding.tvDialogError.visibility = View.VISIBLE
                }
        }
    }
}
