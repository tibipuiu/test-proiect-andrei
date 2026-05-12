export default function Hero() {
  return (
    <header className="hero">
      <div className="kicker">Global Burden of Disease 2023</div>
      <h1>The diseases that don&apos;t kill you but quietly steal your life</h1>
      <p className="subtitle">Deaths show what ends lives. YLDs show what people live with.</p>
      <div className="concept-grid" aria-label="GBD concept explanations">
        <div>
          <strong>Deaths</strong>
          <span>Count lives lost.</span>
        </div>
        <div>
          <strong>YLLs</strong>
          <span>Count years lost because deaths came too early.</span>
        </div>
        <div>
          <strong>YLDs</strong>
          <span>Count years lived with illness, pain, or disability.</span>
        </div>
        <div>
          <strong>DALYs</strong>
          <span>Add fatal and nonfatal burden together.</span>
        </div>
      </div>
    </header>
  );
}
