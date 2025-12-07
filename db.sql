-- BASE DE DATOS nombre: simulador_huella;


  -- TABLA: usuarios
  CREATE TABLE usuarios (
    usu_id INT AUTO_INCREMENT PRIMARY KEY,
    usu_email VARCHAR(150) NOT NULL UNIQUE,
    usu_password VARCHAR(255) NOT NULL,
    usu_nombre VARCHAR(100),
    usu_apellido VARCHAR(100),
    usu_cedula VARCHAR(50),
    usu_edad INT,
    usu_fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    usu_activo TINYINT(1) DEFAULT 1
  );

  -- TABLA: huella_carbonos
  CREATE TABLE huella_carbono (
    hue_id INT AUTO_INCREMENT PRIMARY KEY,
    hue_usuario_id INT NOT NULL,
    hue_fecha_calculo DATETIME DEFAULT CURRENT_TIMESTAMP,
    hue_total_co2 DECIMAL(12,2) DEFAULT 0,
    hue_recomendacion TEXT,
    hue_tipo_periodo ENUM('diario','mensual','anual') DEFAULT 'mensual',
    hue_activo TINYINT(1) DEFAULT 1,
    CONSTRAINT fk_huella_usuario FOREIGN KEY (hue_usuario_id) REFERENCES usuarios(usu_id) ON DELETE RESTRICT
  );

  -- TABLA: factores_emision
  CREATE TABLE factores_emision (
    fac_id INT AUTO_INCREMENT PRIMARY KEY,
    fac_categoria VARCHAR(60) NOT NULL,
    fac_descripcion VARCHAR(255),
    fac_activo TINYINT(1) DEFAULT 1
  );

  -- TABLA: huella_factor (tabla intermedia)
  CREATE TABLE huella_factor (
    huefac_id INT AUTO_INCREMENT PRIMARY KEY,
    huefac_huella_id INT NOT NULL,
    huefac_factor_id INT NULL,
    huefac_categoria VARCHAR(60) NOT NULL,
    huefac_valor_entrada DECIMAL(12,2) NOT NULL,
    huefac_factor_usado DECIMAL(12,6) NOT NULL,
    huefac_total_co2_categoria DECIMAL(12,2) NOT NULL,
    huefac_unidad VARCHAR(30),
    CONSTRAINT fk_huellafactor_huella FOREIGN KEY (huefac_huella_id) REFERENCES huella_carbono(hue_id) ON DELETE CASCADE,
    CONSTRAINT fk_huellafactor_factor FOREIGN KEY (huefac_factor_id) REFERENCES factores_emision(fac_id) ON DELETE SET NULL
  ) ;

  -- TABLA: auditoria_huella_carbono
  CREATE TABLE auditoria_huella_carbono (
    aud_id INT AUTO_INCREMENT PRIMARY KEY,
    aud_hue_id INT NOT NULL,
    aud_usuario_id INT NOT NULL,
    aud_fecha_calculo DATETIME DEFAULT CURRENT_TIMESTAMP,
    aud_valor_huella_carbono DECIMAL(12,2),
    CONSTRAINT fk_auditoria_huella FOREIGN KEY (aud_hue_id) REFERENCES huella_carbono(hue_id) ON DELETE CASCADE,
    CONSTRAINT fk_auditoria_usuario FOREIGN KEY (aud_usuario_id) REFERENCES usuarios(usu_id) ON DELETE RESTRICT
  );