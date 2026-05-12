export default function Methodology() {
  return (
    <details className="methodology">
      <summary>Methodology and cautions</summary>
      <div>
        <p>
          Data source: Global Burden of Disease 2023, IHME / GHDx. This dashboard is designed for exploratory
          public-interest storytelling, not medical advice.
        </p>
        <ul>
          <li>Deaths show fatal burden: how many people died from a cause.</li>
          <li>YLDs show nonfatal disability burden: years people live with illness, injury, pain, or impairment.</li>
          <li>DALYs combine fatal and nonfatal burden by adding YLLs and YLDs.</li>
          <li>Age-standardized rates help compare places with different population age structures.</li>
          <li>Uncertainty intervals are shown in tooltips where the CSV includes lower and upper estimates.</li>
        </ul>
      </div>
    </details>
  );
}
